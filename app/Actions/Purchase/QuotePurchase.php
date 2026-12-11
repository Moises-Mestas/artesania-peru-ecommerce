<?php

namespace App\Actions\Purchase;

use App\Enums\ProductStatus;
use App\Models\CartItem;
use App\Models\DeliveryMethod;
use App\Models\ProductVariant;
use App\Models\ShoppingCart;
use Illuminate\Validation\ValidationException;

class QuotePurchase
{
    public static function cents(string $amount): int
    {
        [$soles, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return (int) $soles * 100 + (int) str_pad($fraction, 2, '0');
    }

    /** @return array<string, mixed> */
    public function make(?ShoppingCart $cart, ?DeliveryMethod $method = null): array
    {
        $items = $cart?->items()->with(['stock.product.variants', 'stock.product.category:id,name', 'stock.product.primaryPhoto', 'stock.variant'])->orderBy('id')->get() ?? collect();
        $lines = [];
        $subtotal = $discount = 0;
        $ready = $items->isNotEmpty();

        foreach ($items as $item) {
            $line = $this->line($item);
            $lines[] = $line;
            $subtotal += $line['normal_price'] * $line['quantity'];
            $discount += ($line['normal_price'] - $line['unit_price']) * $line['quantity'];
            $ready = $ready && $line['ready'];
        }

        $shipping = $method->fee ?? 0;
        $signature = array_map(fn (array $line): array => array_intersect_key($line, array_flip([
            'id', 'inventory_item_id', 'quantity', 'normal_price', 'unit_price', 'ready',
        ])), $lines);

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping' => $shipping,
            'total' => $subtotal - $discount + $shipping,
            'ready' => $ready,
            'token' => $cart?->checkout_token,
            'signature' => hash_hmac('sha256', json_encode([
                $cart?->checkout_token, $signature, $method?->id, $method?->type, $shipping,
            ], JSON_THROW_ON_ERROR), (string) config('app.key')),
        ];
    }

    /** @return array<string, mixed> */
    private function line(CartItem $item): array
    {
        $stock = $item->stock;
        $product = $stock?->product;

        if ($product === null) {
            throw ValidationException::withMessages(['cart' => 'Una ficha del carrito ya no está disponible.']);
        }

        $normal = self::cents($product->price);
        $unit = $product->promotional_price === null ? $normal : min($normal, self::cents($product->promotional_price));
        $choices = $product->variants->map(fn (ProductVariant $variant): array => [
            'id' => $variant->id,
            'label' => $variant->label(),
        ]);

        return [
            'id' => $item->id, 'inventory_item_id' => $item->inventory_item_id,
            'product_id' => $product->id, 'name' => $product->name, 'sku' => $product->sku,
            'photo_url' => $product->status === ProductStatus::Active && $product->primaryPhoto
                ? route('shop.products.photos.show', [$product, $product->primaryPhoto], absolute: false) : null,
            'category_id' => $product->category_id, 'category_name' => $product->category?->name,
            'variant_id' => $stock->variant_id,
            'variant' => $stock->variant_id === null ? null : $stock->label(),
            'variants' => $choices,
            'quantity' => $item->quantity,
            'available' => $stock->available(),
            'normal_price' => $normal, 'unit_price' => $unit,
            'ready' => $product->status === ProductStatus::Active
                && ($choices->isEmpty() === ($stock->variant_id === null))
                && $stock->available() >= $item->quantity,
        ];
    }
}
