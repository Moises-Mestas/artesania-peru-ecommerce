<?php

namespace App\Actions\Purchase;

use App\Actions\Inventory\ManageStock;
use App\Enums\OrderStatus;
use App\Models\CustomerAddress;
use App\Models\DeliveryMethod;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShoppingCart;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlaceOrder
{
    public const RESERVATION_MINUTES = 30;

    public function __construct(private QuotePurchase $quotes, private ManageCart $carts, private ManageStock $stock) {}

    /** @param array<string, mixed> $data */
    public function handle(User $user, ShoppingCart $cart, array $data): Order
    {
        return DB::transaction(function () use ($user, $cart, $data): Order {
            $current = ShoppingCart::query()->where('user_id', $user->id)->lockForUpdate()->findOrFail($cart->id);
            $existing = Order::query()->where('user_id', $user->id)->where('checkout_token', $data['token'])->first();

            if ($existing !== null) {
                return $existing;
            }

            if ($current->checkout_token !== $data['token']) {
                throw ValidationException::withMessages(['cart' => 'El carrito cambió. Revisa el resumen actualizado.']);
            }

            $method = DeliveryMethod::query()->where('active', true)->whereKey((int) $data['delivery_method_id'])->sharedLock()->first();

            if ($method === null) {
                throw ValidationException::withMessages(['delivery_method_id' => 'La modalidad seleccionada ya no está disponible.']);
            }

            $address = $method->type === 'shipping' && isset($data['address_id'])
                ? CustomerAddress::query()->where('user_id', $user->id)->whereKey((int) $data['address_id'])->first()
                : null;

            if ($method->type === 'shipping' && $address === null) {
                throw ValidationException::withMessages(['address_id' => 'Selecciona una dirección de tu cuenta.']);
            }

            $itemIds = $current->items()->pluck('inventory_item_id');
            $productIds = InventoryItem::query()->whereIn('id', $itemIds)->pluck('product_id');
            Product::query()->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get();
            $items = InventoryItem::query()->whereIn('id', $itemIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $quote = $this->quotes->make($current, $method);

            if (! $quote['ready']) {
                throw ValidationException::withMessages(['cart' => 'Revisa los productos y sus existencias antes de continuar.']);
            }

            if (! hash_equals($quote['signature'], $data['signature'])) {
                throw ValidationException::withMessages(['cart' => 'Los precios, la modalidad o el carrito cambiaron. Revisa el resumen actualizado.']);
            }

            $order = Order::create([
                'user_id' => $user->id,
                'checkout_token' => $data['token'],
                'code' => 'ART-'.Str::upper(Str::ulid()->toString()),
                'status' => OrderStatus::Pending,
                'delivery_method_id' => $method->id, 'delivery_type' => $method->type,
                'delivery_name' => $method->name, 'delivery_instructions' => $method->instructions,
                'recipient' => $data['recipient'], 'email' => $user->email, 'phone' => $data['phone'],
                'address' => $address?->only(['street', 'district', 'province', 'region', 'reference']),
                'subtotal' => $quote['subtotal'], 'discount' => $quote['discount'],
                'shipping' => $quote['shipping'], 'total' => $quote['total'],
                'expires_at' => now()->addMinutes(self::RESERVATION_MINUTES),
            ]);

            foreach ($quote['lines'] as $line) {
                $reservation = $this->stock->reserve($items->get($line['inventory_item_id']), $line['quantity'], Str::uuid()->toString(), $user);
                $order->lines()->create([
                    'inventory_reservation_id' => $reservation->id, 'name' => $line['name'], 'sku' => $line['sku'],
                    'variant' => $line['variant'], 'quantity' => $line['quantity'],
                    'product_id' => $line['product_id'], 'category_id' => $line['category_id'], 'category_name' => $line['category_name'],
                    'normal_price' => $line['normal_price'], 'unit_price' => $line['unit_price'],
                ]);
            }

            $order->events()->create(['status' => OrderStatus::Pending->value]);
            $current->items()->delete();
            $this->carts->renew($current);

            return $order;
        }, attempts: 3);
    }
}
