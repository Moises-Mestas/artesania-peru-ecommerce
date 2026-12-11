<?php

namespace App\Http\Controllers;

use App\Actions\Purchase\ManageCart;
use App\Actions\Purchase\QuotePurchase;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController
{
    public function index(Request $request, ManageCart $carts, QuotePurchase $quotes): Response
    {
        return Inertia::render('shop/cart', ['quote' => $quotes->make($carts->resolve($request))]);
    }

    public function store(Request $request, Product $product, ManageCart $carts): RedirectResponse
    {
        $data = $this->quantity($request);
        $cart = $carts->resolve($request, create: true);
        $carts->save($cart, $product, $data['variant'], $data['quantity']);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Producto agregado al carrito.']);

        return to_route('shop.cart.index');
    }

    public function update(Request $request, int $line, ManageCart $carts): RedirectResponse
    {
        $data = $this->quantity($request);
        $cart = $carts->resolve($request);
        abort_if($cart === null, 404);
        $product = $cart->items()->with('stock.product')->whereKey($line)->firstOrFail()->stock?->product;
        abort_if($product === null, 404);
        $carts->save($cart, $product, $data['variant'], $data['quantity'], $line);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Carrito actualizado.']);

        return to_route('shop.cart.index');
    }

    public function destroy(Request $request, int $line, ManageCart $carts): RedirectResponse
    {
        $cart = $carts->resolve($request);
        abort_if($cart === null, 404);
        $carts->remove($cart, $line);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pieza retirada del carrito.']);

        return to_route('shop.cart.index');
    }

    /** @return array{variant: int|null, quantity: int} */
    private function quantity(Request $request): array
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'between:1,'.ManageCart::MAX_QUANTITY],
            'variant_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'quantity.required' => 'Indica cuántas unidades quieres.',
            'quantity.integer' => 'La cantidad debe ser un número entero.',
            'quantity.between' => 'La cantidad debe estar entre :min y :max unidades.',
            'variant_id.integer' => 'Selecciona una variante válida.',
            'variant_id.min' => 'Selecciona una variante válida.',
        ]);

        return ['variant' => isset($data['variant_id']) ? (int) $data['variant_id'] : null, 'quantity' => (int) $data['quantity']];
    }
}
