<?php

namespace App\Actions\Purchase;

use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\Product;
use App\Models\ShoppingCart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageCart
{
    public const MAX_QUANTITY = 999;

    public const COOKIE = 'artesania_cart';

    public function resolve(Request $request, bool $create = false): ?ShoppingCart
    {
        $token = $request->cookie(self::COOKIE);
        $guest = is_string($token) && Str::isUuid($token)
            ? ShoppingCart::query()->whereNull('user_id')->where('guest_token', $token)->first()
            : null;

        $user = $request->user();

        if ($user?->role === UserRole::Customer) {
            if ($guest === null && ! $create) {
                return ShoppingCart::query()->where('user_id', $user->id)->first();
            }

            $cart = DB::transaction(function () use ($user, $guest): ShoppingCart {
                $cart = ShoppingCart::query()->firstOrCreate(['user_id' => $user->id], ['checkout_token' => Str::uuid()->toString()]);
                $current = ShoppingCart::query()->lockForUpdate()->findOrFail($cart->id);
                $source = $guest === null ? null : ShoppingCart::query()->lockForUpdate()->find($guest->id);

                if ($source !== null) {
                    foreach ($source->items()->get() as $item) {
                        $line = $current->items()->firstOrNew(['inventory_item_id' => $item->inventory_item_id]);
                        $line->quantity = min(self::MAX_QUANTITY, ($line->quantity ?? 0) + $item->quantity);
                        $line->save();
                    }

                    $source->delete();
                    $this->renew($current);
                }

                return $current;
            }, attempts: 3);

            if ($token !== null) {
                Cookie::queue(Cookie::forget(self::COOKIE));
            }

            return $cart;
        }

        if ($guest === null && $create) {
            $guest = ShoppingCart::create([
                'guest_token' => Str::uuid()->toString(),
                'checkout_token' => Str::uuid()->toString(),
            ]);
            Cookie::queue(self::COOKIE, $guest->guest_token, 60 * 24 * 30);
        }

        return $guest;
    }

    public function save(ShoppingCart $cart, Product $product, ?int $variant, int $quantity, ?int $lineId = null): void
    {
        DB::transaction(function () use ($cart, $product, $variant, $quantity, $lineId): void {
            $current = ShoppingCart::query()->lockForUpdate()->findOrFail($cart->id);
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            $source = $lineId === null ? null : $current->items()->whereKey($lineId)->firstOrFail();

            if ($source !== null && $source->stock?->product_id !== $product->id) {
                abort(404);
            }

            if ($product->status !== ProductStatus::Active) {
                throw ValidationException::withMessages(['quantity' => 'Este producto ya no está publicado.']);
            }

            if ($product->variants()->exists() !== ($variant !== null)) {
                throw ValidationException::withMessages(['variant_id' => 'Selecciona una variante disponible para este producto.']);
            }

            $stock = $product->inventoryItems()->where('variant_id', $variant)->lockForUpdate()->first();

            if ($stock === null) {
                throw ValidationException::withMessages(['variant_id' => 'La variante seleccionada ya no está disponible.']);
            }

            $target = $current->items()->firstOrNew(['inventory_item_id' => $stock->id]);
            $otherQuantity = $source !== null && $source->inventory_item_id === $stock->id
                ? 0 : ($target->quantity ?? 0);
            $total = $quantity + $otherQuantity;

            if ($total < 1 || $total > self::MAX_QUANTITY || $total > $stock->available()) {
                throw ValidationException::withMessages(['quantity' => 'No hay unidades disponibles para la cantidad solicitada.']);
            }

            $target->quantity = $total;
            $target->save();

            if ($source !== null && $source->id !== $target->id) {
                $source->delete();
            }

            $this->renew($current);
        }, attempts: 3);
    }

    public function remove(ShoppingCart $cart, int $lineId): void
    {
        DB::transaction(function () use ($cart, $lineId): void {
            $current = ShoppingCart::query()->lockForUpdate()->findOrFail($cart->id);
            $current->items()->whereKey($lineId)->firstOrFail()->delete();
            $this->renew($current);
        }, attempts: 3);
    }

    public function renew(ShoppingCart $cart): void
    {
        $cart->checkout_token = Str::uuid()->toString();
        $cart->save();
    }
}
