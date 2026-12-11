<?php

namespace App\Http\Controllers;

use App\Actions\Purchase\ManageCart;
use App\Actions\Purchase\OrderLifecycle;
use App\Actions\Purchase\PlaceOrder;
use App\Actions\Purchase\QuotePurchase;
use App\Models\CustomerAddress;
use App\Models\DeliveryMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController
{
    public function show(Request $request, ManageCart $carts, QuotePurchase $quotes, OrderLifecycle $orders): Response
    {
        $cart = $carts->resolve($request);
        $orders->expireForCart($cart);
        $methods = DeliveryMethod::query()->where('active', true)->orderBy('id')->get();
        $method = $methods->firstWhere('id', $request->integer('delivery')) ?? $methods->first();

        return Inertia::render('shop/checkout', [
            'quote' => $quotes->make($cart, $method),
            'deliveryMethods' => $methods,
            'deliveryId' => $method?->id,
            'addresses' => CustomerAddress::query()->where('user_id', $request->user()->id)->latest('id')->get(),
            'holdMinutes' => PlaceOrder::RESERVATION_MINUTES,
        ]);
    }

    public function address(Request $request): RedirectResponse
    {
        $request->user()->addresses()->create(CustomerAddress::validated($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dirección guardada.']);

        return back(fallback: route('shop.checkout.show'));
    }

    public function store(Request $request, ManageCart $carts, PlaceOrder $place, OrderLifecycle $orders): RedirectResponse
    {
        $data = $request->validate([
            'delivery_method_id' => ['required', 'integer'],
            'address_id' => ['nullable', 'integer'],
            'recipient' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^[+0-9][0-9 ().-]{5,30}$/'],
            'token' => ['required', 'uuid'],
            'signature' => ['required', 'string', 'size:64'],
        ], [
            'delivery_method_id.*' => 'Selecciona una modalidad de entrega.',
            'address_id.integer' => 'Selecciona una dirección válida.',
            'recipient.required' => 'Indica el nombre de contacto.',
            'recipient.string' => 'Indica un nombre de contacto válido.',
            'recipient.max' => 'Usa un nombre de contacto de hasta :max caracteres.',
            'phone.*' => 'Indica un teléfono de contacto válido.',
            'token.*' => 'Vuelve al carrito para cargar un resumen actualizado.',
            'signature.*' => 'Vuelve al carrito para cargar un resumen actualizado.',
        ]);

        $cart = $carts->resolve($request, create: true);
        $orders->expireForCart($cart);
        $order = $place->handle($request->user(), $cart, $data);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pedido registrado. Puedes continuar al pago.']);

        return to_route('customer.orders.show', $order);
    }
}
