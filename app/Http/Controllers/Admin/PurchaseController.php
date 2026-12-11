<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Payments\ManagePayments;
use App\Actions\Payments\MercadoPagoSandbox;
use App\Actions\Purchase\OrderLifecycle;
use App\Actions\Purchase\QuotePurchase;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DeliveryMethod;
use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseController
{
    public function orders(Request $request, OrderLifecycle $lifecycle): Response
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:44'], 'status' => ['nullable', Rule::enum(OrderStatus::class)]]);
        $lifecycle->expireDue();
        $orders = Order::query();

        if (filled($filters['q'] ?? null)) {
            $orders->whereLike('code', '%'.strtoupper($filters['q']).'%');
        }

        if (filled($filters['status'] ?? null)) {
            $orders->where('status', $filters['status']);
        }

        return Inertia::render('orders/index', ['orders' => $orders->latest('id')->paginate(15, Order::LIST_COLUMNS)->withQueryString(), 'admin' => true, 'filters' => $filters]);
    }

    public function order(Order $order, OrderLifecycle $lifecycle, MercadoPagoSandbox $gateway): Response
    {
        $lifecycle->expireDue(Order::query()->whereKey($order->id));
        $order->refresh();
        $attempts = $order->payments()->latest('id')->get();
        $applied = $attempts->first(fn (PaymentAttempt $attempt): bool => $attempt->applied_at !== null);

        return Inertia::render('orders/detail', [
            'order' => $order->load(['lines', 'events']),
            'admin' => true,
            'nextStatuses' => $lifecycle->availableTransitions($order),
            'payments' => $attempts->map(fn (PaymentAttempt $attempt): array => $attempt->summary(admin: true)),
            'canRefund' => $gateway->ready() && $applied?->status === PaymentStatus::Approved && $applied->environment === 'sandbox',
        ]);
    }

    public function refund(Order $order, ManagePayments $payments): RedirectResponse
    {
        $payments->requestRefund($order);

        return to_route('admin.orders.show', $order);
    }

    public function status(Request $request, Order $order, OrderLifecycle $lifecycle): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'tracking' => ['nullable', 'string', 'max:120'],
        ]);

        $lifecycle->transition($order, OrderStatus::from($data['status']), $request->user(), $data['tracking'] ?? null);

        return to_route('admin.orders.show', $order);
    }

    public function methods(): Response
    {
        return Inertia::render('admin/delivery/index', ['methods' => DeliveryMethod::query()->orderBy('id')->get()]);
    }

    public function addMethod(Request $request): RedirectResponse
    {
        return $this->saveMethod($request, new DeliveryMethod);
    }

    public function updateMethod(Request $request, DeliveryMethod $method): RedirectResponse
    {
        return $this->saveMethod($request, $method);
    }

    private function saveMethod(Request $request, DeliveryMethod $method): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['shipping', 'pickup'])],
            'name' => ['required', 'string', 'max:100'],
            'instructions' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'active' => ['required', 'boolean'],
        ]);

        $method->fill(Arr::except($data, 'price') + ['fee' => QuotePurchase::cents((string) $data['price'])])->save();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Modalidad guardada.']);

        return to_route('admin.delivery.index');
    }
}
