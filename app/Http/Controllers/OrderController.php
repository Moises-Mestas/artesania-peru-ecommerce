<?php

namespace App\Http\Controllers;

use App\Actions\Payments\ManagePayments;
use App\Actions\Purchase\OrderLifecycle;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Support\LocalDemo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController
{
    public function index(Request $request, OrderLifecycle $orders): Response
    {
        $query = $request->user()->orders()->getQuery();
        $orders->expireDue(clone $query);

        return Inertia::render('orders/index', [
            'orders' => $query->latest('id')->paginate(15, Order::LIST_COLUMNS),
            'admin' => false,
            'filters' => [],
        ]);
    }

    public function show(Request $request, Order $order, OrderLifecycle $orders, ManagePayments $payments): Response
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $orders->expireDue(Order::query()->whereKey($order->id));
        $attempts = $order->payments()->latest('id')->get();
        $latest = $attempts->first();

        return Inertia::render('orders/detail', [
            'order' => $order->refresh()->load(['lines', 'events']),
            'admin' => false,
            'nextStatuses' => [],
            'payments' => $attempts->map(fn (PaymentAttempt $attempt): array => $attempt->summary()),
            'canPay' => $payments->canPay($order, $latest) || (LocalDemo::active() && $payments->orderAcceptsPayment($order, $latest)),
            'canAuthenticate' => $order->status === OrderStatus::Pending && $latest?->status === PaymentStatus::Pending
                && $latest->environment === 'sandbox' && $latest->provider_detail === 'pending_challenge',
        ]);
    }

    public function cancel(Request $request, Order $order, OrderLifecycle $orders): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $orders->transition($order, OrderStatus::Cancelled, $request->user());

        return to_route('customer.orders.show', $order);
    }
}
