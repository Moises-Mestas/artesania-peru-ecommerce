<?php

namespace App\Actions\Payments;

use App\Actions\Purchase\OrderLifecycle;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Models\User;
use App\Support\LocalDemo;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SimulateDemoPayment
{
    public function __construct(private ManagePayments $payments, private OrderLifecycle $orders) {}

    public function handle(Order $order, User $customer, string $outcome, string $clientKey): PaymentAttempt
    {
        abort_unless(LocalDemo::active() && $order->user_id === $customer->id, 404);
        [$status, $detail] = match ($outcome) {
            'approve' => ['processed', 'accredited'],
            'reject' => ['failed', 'insufficient_amount'],
            'cancel' => ['canceled', 'canceled'],
            default => throw new \InvalidArgumentException('Resultado de demostración desconocido.'),
        };
        $id = 'ORDDEMO'.Str::upper(Str::ulid()->toString());
        $paymentId = 'PAYDEMO'.Str::upper(Str::ulid()->toString());
        $amount = sprintf('%d.%02d', intdiv($order->total, 100), $order->total % 100);
        $previous = config('services.mercadopago');
        $originalHttp = Http::getFacadeRoot();
        $reference = null;

        try {
            Http::swap(new Factory);
            Http::preventStrayRequests();
            Http::fake(function (Request $request) use (&$reference, $amount, $status, $detail, $id, $paymentId) {
                $url = 'https://api.mercadopago.com/v1/orders';
                if ($request->method() === 'POST' && $request->url() === $url) {
                    $reference = $request->data()['external_reference'];

                    return Http::response(['id' => $id], 201);
                }

                abort_unless($request->method() === 'GET' && $request->url() === $url.'/'.$id && is_string($reference), 503);

                return Http::response([
                    'id' => $id, 'external_reference' => $reference, 'type' => 'online', 'user_id' => '1',
                    'live_mode' => false, 'country_code' => 'PER', 'currency' => 'PEN',
                    'total_amount' => $amount, 'status' => $status, 'status_detail' => $detail,
                    'total_paid_amount' => $status === 'processed' ? $amount : '0.00',
                    'transactions' => ['payments' => [[
                        'id' => $paymentId, 'amount' => $amount, 'status' => $status, 'status_detail' => $detail,
                    ]]],
                ]);
            });

            config(['services.mercadopago' => [
                'sandbox' => true, 'access_token' => 'demo-local', 'public_key' => 'demo-local',
                'seller_id' => '1', 'webhook_secret' => 'demo-local',
            ]]);

            $payment = $this->payments->submit($order, [
                'client_key' => $clientKey, 'payment_token' => str_repeat('a', 32), 'method' => 'visa', 'type' => 'debit_card',
            ])['attempt'];
        } finally {
            Http::swap($originalHttp);
            config(['services.mercadopago' => $previous]);
        }

        if ($outcome === 'cancel' && $payment->status === PaymentStatus::Cancelled) {
            $this->orders->transition($order, OrderStatus::Cancelled, $customer);
        }

        return $payment;
    }
}
