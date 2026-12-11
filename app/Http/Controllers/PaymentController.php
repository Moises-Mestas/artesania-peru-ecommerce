<?php

namespace App\Http\Controllers;

use App\Actions\Payments\ManagePayments;
use App\Actions\Payments\MercadoPagoSandbox;
use App\Actions\Payments\SimulateDemoPayment;
use App\Actions\Payments\VerifyMercadoPagoPayment;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Support\LocalDemo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController
{
    public function show(Request $request, Order $order, MercadoPagoSandbox $gateway, ManagePayments $payments, VerifyMercadoPagoPayment $verify): Response
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $latest = $order->payments()->latest('id')->first();
        $challenge = null;

        if ($gateway->ready() && $order->status === OrderStatus::Pending && $order->expires_at->isFuture()
            && $latest?->status === PaymentStatus::Pending && $latest->environment === 'sandbox' && $latest->provider_detail === 'pending_challenge'
            && $latest->provider_order_id !== null) {
            $challenge = $verify->handle($latest->provider_order_id, $latest)['challenge'] ?? null;
            $order->refresh();
        }

        return Inertia::render('shop/pay', [
            'code' => $order->code,
            'amount' => $order->total,
            'expiresAt' => $order->expires_at,
            'publicKey' => $payments->canPay($order, $latest) ? $gateway->publicKey() : null,
            'yapeEnabled' => $gateway->yapeEnabled(),
            'challenge' => $challenge,
            'canSimulate' => LocalDemo::active() && $payments->orderAcceptsPayment($order, $latest),
        ]);
    }

    public function simulate(Request $request, Order $order, SimulateDemoPayment $payments): RedirectResponse
    {
        abort_unless(LocalDemo::active() && $order->user_id === $request->user()->id, 404);
        $data = $request->validate([
            'outcome' => ['required', Rule::in(['approve', 'reject', 'cancel'])],
            'client_key' => ['required', 'uuid'],
        ]);
        $payments->handle($order, $request->user(), $data['outcome'], $data['client_key']);

        return to_route('customer.orders.show', $order);
    }

    public function store(Request $request, Order $order, ManagePayments $payments): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $yape = $request->input('method') === 'yape';
        $data = $request->validate([
            'client_key' => ['required', 'uuid'],
            'payment_token' => ['required', 'string', 'regex:/\A[a-fA-F0-9]{32}\z/'],
            'method' => ['required', 'string', 'regex:/\A[a-z0-9_]{1,24}\z/'],
            'type' => ['required', Rule::in($yape ? ['debit_card'] : ['credit_card', 'debit_card'])],
            'yape_phone' => [Rule::requiredIf($yape), 'nullable', 'string', 'regex:/\A11111111[1-8]\z/'],
            'document_type' => ['required_with:document', 'nullable', 'string', 'regex:/\A[A-Z]{1,8}\z/'],
            'document' => ['required_with:document_type', 'nullable', 'string', 'regex:/\A[a-zA-Z0-9]{4,20}\z/'],
        ]);

        $result = $payments->submit($order, $data);

        return response()->json([
            'status' => $result['attempt']->status->value,
            'challenge' => $result['challenge'],
        ]);
    }
}
