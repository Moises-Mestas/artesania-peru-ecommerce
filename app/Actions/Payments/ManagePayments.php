<?php

namespace App\Actions\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class ManagePayments
{
    public function __construct(private MercadoPagoSandbox $gateway, private VerifyMercadoPagoPayment $verify) {}

    public function canPay(Order $order, ?PaymentAttempt $latest): bool
    {
        return $this->gateway->ready() && $this->orderAcceptsPayment($order, $latest);
    }

    public function orderAcceptsPayment(Order $order, ?PaymentAttempt $latest): bool
    {
        return $order->status === OrderStatus::Pending && $order->total > 0
            && $order->expires_at->isFuture() && ($latest === null || $latest->status->permitsNewAttempt());
    }

    /** @param array<string, mixed> $data
     * @return array{attempt: PaymentAttempt, challenge: ?string}
     */
    public function submit(Order $order, #[\SensitiveParameter] array $data): array
    {
        abort_unless($this->gateway->ready(), 503, 'El pago de prueba aún no está habilitado.');

        if ($data['method'] === 'yape' && ! $this->gateway->yapeEnabled()) {
            throw ValidationException::withMessages(['method' => 'Yape aún no está habilitado para las pruebas.']);
        }

        [$attempt, $send] = DB::transaction(function () use ($order, $data): array {
            $current = Order::query()->lockForUpdate()->findOrFail($order->id);
            $existing = $current->payments()->where('client_key', $data['client_key'])->first();
            $latest = $current->payments()->latest('id')->first();

            if ($existing !== null) {
                return [$existing, false];
            }
            if ($latest !== null && ! $latest->status->permitsNewAttempt()) {
                return [$latest, false];
            }
            if (! $this->canPay($current, $latest)) {
                throw ValidationException::withMessages(['payment' => 'El pedido ya no admite pagos.']);
            }

            return [$current->payments()->create([
                'reference' => Str::uuid()->toString(),
                'client_key' => $data['client_key'],
                'status' => PaymentStatus::Submitting,
                'method' => $data['method'] === 'yape' ? 'yape' : 'card',
                'currency' => 'PEN',
                'amount' => $current->total,
            ]), true];
        }, attempts: 3);

        if (! $send) {
            return ['attempt' => $attempt, 'challenge' => null];
        }

        try {
            $id = $this->gateway->create($order, $attempt, $data);
            if ($id === null) {
                PaymentAttempt::query()->whereKey($attempt->id)->where('status', PaymentStatus::Submitting)
                    ->update(['status' => PaymentStatus::Rejected]);
            } else {
                $result = $this->verify->handle($id, $attempt);
                if ($result !== null) {
                    return $result;
                }
            }
        } catch (HttpExceptionInterface $exception) {
            if (! in_array($exception->getStatusCode(), [422, 503], true)) {
                throw $exception;
            }
        }

        return ['attempt' => $attempt->refresh(), 'challenge' => null];
    }

    public function requestRefund(Order $order): void
    {
        abort_unless($this->gateway->ready(), 503, 'El pago de prueba aún no está habilitado.');

        DB::transaction(function () use ($order): void {
            $current = Order::query()->lockForUpdate()->findOrFail($order->id);
            $payment = $current->payments()->where('environment', 'sandbox')->whereNotNull('applied_at')->lockForUpdate()->first();

            if ($payment?->refund_key !== null || $payment?->status === PaymentStatus::Refunded) {
                return;
            }
            if ($payment?->status !== PaymentStatus::Approved) {
                throw ValidationException::withMessages(['refund' => 'Solo se puede solicitar la devolución completa de un pago aprobado.']);
            }

            $payment->update(['refund_key' => Str::uuid()->toString(), 'status' => PaymentStatus::RefundPending]);
        }, attempts: 3);
    }

    public function reconcileDue(): int
    {
        if (! $this->gateway->ready()) {
            return 0;
        }

        $attempts = PaymentAttempt::query()->where('environment', 'sandbox')->whereIn('status', [
            PaymentStatus::Submitting, PaymentStatus::Pending, PaymentStatus::RefundPending,
        ])->where(fn ($query) => $query->whereNull('last_checked_at')->orWhere('last_checked_at', '<=', now()->subMinute()))
            ->orderByRaw('last_checked_at ASC NULLS FIRST')->orderBy('id')->limit(8)->get();
        $failures = 0;

        foreach ($attempts as $attempt) {
            $attempt->update(['last_checked_at' => now()]);

            try {
                $id = $attempt->provider_order_id ?? $this->gateway->search($attempt);
                if ($id === null) {
                    continue;
                }
                $result = $this->verify->handle($id, $attempt);
                if ($result === null) {
                    continue;
                }
                $current = $result['attempt'];
                if ($current->status === PaymentStatus::RefundPending) {
                    $this->gateway->refund($current);
                    $this->verify->handle($id, $current);
                } elseif ($current->status === PaymentStatus::Pending) {
                    $order = Order::query()->findOrFail($current->order_id);
                    if ($order->status !== OrderStatus::Pending || $order->expires_at->isPast()) {
                        $this->gateway->cancel($current);
                        $this->verify->handle($id, $current);
                    }
                }
            } catch (HttpExceptionInterface $exception) {
                if (! in_array($exception->getStatusCode(), [422, 503], true)) {
                    throw $exception;
                }
                $failures++;
            }
        }

        return $failures;
    }
}
