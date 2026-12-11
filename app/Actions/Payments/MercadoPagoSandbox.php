<?php

namespace App\Actions\Payments;

use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;

class MercadoPagoSandbox
{
    public function ready(): bool
    {
        return app()->environment(['local', 'testing'])
            && config('services.mercadopago.sandbox') === true
            && filled($this->publicKey())
            && filled(config('services.mercadopago.access_token'))
            && filled(config('services.mercadopago.webhook_secret'))
            && ctype_digit($this->sellerId());
    }

    public function publicKey(): string
    {
        return (string) config('services.mercadopago.public_key');
    }

    public function yapeEnabled(): bool
    {
        return config('services.mercadopago.yape') === true;
    }

    /** @return array{card: bool, yape: bool} */
    public function availableMethods(): array
    {
        $response = $this->send('GET', '/v1/payment_methods');
        $methods = $response->json();

        if (! $response->successful() || ! is_array($methods) || ! array_is_list($methods)) {
            throw $this->unavailable();
        }

        $available = ['card' => false, 'yape' => false];
        foreach ($methods as $method) {
            if (! is_array($method) || ($method['status'] ?? null) !== 'active') {
                continue;
            }

            if (($method['id'] ?? null) === 'yape') {
                $available['yape'] = true;
            } elseif (in_array($method['payment_type_id'] ?? null, ['credit_card', 'debit_card'], true)) {
                $available['card'] = true;
            }
        }

        return $available;
    }

    public function sellerId(): string
    {
        return (string) config('services.mercadopago.seller_id');
    }

    /** @param array<string, mixed> $data */
    public function create(Order $order, PaymentAttempt $attempt, #[\SensitiveParameter] array $data): ?string
    {
        $method = [
            'id' => $data['method'],
            'type' => $data['type'],
            'token' => $data['payment_token'],
        ];
        if ($data['method'] !== 'yape') {
            $method['installments'] = 1;
        }
        $payer = ['email' => $order->email];
        if (isset($data['document'])) {
            $payer['identification'] = ['type' => $data['document_type'], 'number' => $data['document']];
        }
        $settings = [];
        if ($data['method'] === 'yape') {
            $payer['entity_type'] = 'individual';
            $payer['phone'] = ['area_code' => '51', 'number' => $data['yape_phone']];
        } elseif ($data['type'] === 'credit_card') {
            $settings['config']['online']['transaction_security'] = ['validation' => 'on_fraud_risk', 'liability_shift' => 'required'];
        }

        $amount = sprintf('%d.%02d', intdiv($attempt->amount, 100), $attempt->amount % 100);
        $response = $this->send('POST', '/v1/orders', [
            'type' => 'online',
            'processing_mode' => 'automatic',
            'external_reference' => $attempt->reference,
            'total_amount' => $amount,
            'payer' => $payer,
            'transactions' => ['payments' => [['amount' => $amount, 'payment_method' => $method]]],
        ] + $settings, $attempt->reference);

        $id = $response->json('id') ?? $response->json('data.id') ?? $response->json('errors.0.data.id');
        if (self::isOrderId($id)) {
            return $id;
        }

        if ($response->status() === 400 && in_array($response->json('errors.0.code'), [
            'invalid_card_token', 'bad_filled_card_data', 'invalid_installments',
        ], true)) {
            return null;
        }

        throw $this->unavailable();
    }

    /** @return array<string, mixed>|null */
    public function read(string $id): ?array
    {
        abort_unless(self::isOrderId($id), 404);
        $response = $this->send('GET', '/v1/orders/'.$id);
        if ($response->notFound()) {
            return null;
        }
        $remote = $response->json();
        if (! $response->successful() || ! is_array($remote) || ($remote['id'] ?? null) !== $id) {
            throw $this->unavailable();
        }

        return $remote;
    }

    public function search(PaymentAttempt $attempt): ?string
    {
        $response = $this->send('GET', '/v1/orders/search', [
            'external_reference' => $attempt->reference,
            'begin_date' => $attempt->created_at->copy()->subMinutes(5)->utc()->toIso8601String(),
            'end_date' => $attempt->created_at->copy()->addDay()->utc()->toIso8601String(),
        ]);
        $orders = $response->json('data');
        if (! $response->successful() || ! is_array($orders)) {
            throw $this->unavailable();
        }

        foreach ($orders as $order) {
            if (($order['external_reference'] ?? null) === $attempt->reference && self::isOrderId($order['id'] ?? null)) {
                return $order['id'];
            }
        }

        return null;
    }

    public function refund(PaymentAttempt $attempt): void
    {
        $response = $this->send('POST', '/v1/orders/'.$attempt->provider_order_id.'/refund', [], $attempt->refund_key);
        if (! $response->successful()) {
            throw $this->unavailable();
        }
    }

    public function cancel(PaymentAttempt $attempt): void
    {
        $this->send('POST', '/v1/orders/'.$attempt->provider_order_id.'/cancel', [], 'cancel-'.$attempt->reference);
    }

    public static function isOrderId(mixed $id): bool
    {
        return is_string($id) && preg_match('/\AORD[0-9A-Z]{15,40}\z/D', $id) === 1;
    }

    /** @param array<string, mixed> $data */
    private function send(string $method, string $path, #[\SensitiveParameter] array $data = [], ?string $key = null): Response
    {
        abort_unless($this->ready(), 503, 'El pago de prueba aún no está habilitado.');
        /** @var PendingRequest $request */
        $request = Http::baseUrl('https://api.mercadopago.com')->acceptJson()->asJson()
            ->withToken((string) config('services.mercadopago.access_token'))
            ->withoutRedirecting()->connectTimeout(2)->timeout(5);
        if ($key !== null) {
            $request->withHeader('X-Idempotency-Key', $key);
        }

        try {
            return $method === 'GET' ? $request->get($path, $data) : $request->post($path, $data ?: (object) []);
        } catch (ConnectionException) {
            throw $this->unavailable();
        }
    }

    private function unavailable(): HttpException
    {
        return new HttpException(503, 'Mercado Pago aún no ha confirmado el resultado.');
    }
}
