<?php

namespace App\Actions\Payments;

use App\Actions\Purchase\OrderLifecycle;
use App\Actions\Purchase\QuotePurchase;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PaymentAttempt;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VerifyMercadoPagoPayment
{
    public function __construct(private MercadoPagoSandbox $gateway, private OrderLifecycle $orders) {}

    /** @return array{attempt: PaymentAttempt, challenge: ?string}|null */
    public function handle(string $id, ?PaymentAttempt $expected = null): ?array
    {
        $payload = $this->gateway->read($id);
        $reference = $payload['external_reference'] ?? null;

        if (! is_string($reference) || ! Str::isUuid($reference)) {
            return null;
        }

        $attempt = PaymentAttempt::query()->where('environment', 'sandbox')->where('reference', $reference)->first();
        if ($attempt === null) {
            return null;
        }

        abort_if($expected !== null && $expected->id !== $attempt->id, 422, 'La referencia de pago no coincide.');
        $transactions = data_get($payload, 'transactions.payments', []);
        abort_unless(is_array($transactions) && count($transactions) <= 1, 422);
        $transaction = $transactions[0] ?? [];
        abort_unless(is_array($transaction), 422);
        $status = $this->remoteStatus($payload);
        $detail = $payload['status_detail'] ?? '';
        $remotePaymentId = $transaction['id'] ?? null;
        $updatedAt = $this->updatedAt($payload['last_updated_date'] ?? null);

        abort_unless(
            ($payload['live_mode'] ?? false) === false
            && ($payload['type'] ?? null) === 'online'
            && (string) ($payload['user_id'] ?? '') === $this->gateway->sellerId()
            && ($payload['country_code'] ?? null) === 'PER'
            && ($payload['currency_id'] ?? $payload['currency'] ?? 'PEN') === $attempt->currency
            && $this->amount($payload['total_amount'] ?? null) === $attempt->amount
            && is_string($payload['status'] ?? null) && preg_match('/\A[a-z_]{1,48}\z/', $payload['status']) === 1
            && (is_string($detail) && preg_match('/\A[a-z0-9_]{0,80}\z/', $detail) === 1),
            422, 'Los datos del pago no coinciden con el pedido.'
        );

        if ($remotePaymentId !== null) {
            abort_unless(is_string($remotePaymentId)
                && preg_match('/\APAY[A-Z0-9]{15,40}\z/', $remotePaymentId) === 1
                && $this->amount($transaction['amount'] ?? null) === $attempt->amount, 422);
        }

        if (in_array($status, [PaymentStatus::Approved, PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded], true)) {
            abort_unless($remotePaymentId !== null, 422);
        }

        if ($status === PaymentStatus::Approved) {
            abort_unless(($transaction['status'] ?? '') === 'processed'
                && ($transaction['status_detail'] ?? '') === 'accredited'
                && $this->amount($payload['total_paid_amount'] ?? $transaction['paid_amount'] ?? null) === $attempt->amount
                && $this->amount($transaction['paid_amount'] ?? $payload['total_paid_amount'] ?? null) === $attempt->amount, 422);
        }

        [$payment, $canAuthenticate] = DB::transaction(function () use ($attempt, $payload, $remotePaymentId, $id, $status, $detail, $updatedAt): array {
            $order = Order::query()->lockForUpdate()->findOrFail($attempt->order_id);
            $current = PaymentAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            abort_if(($current->provider_order_id !== null && $current->provider_order_id !== $id)
                || ($current->provider_payment_id !== null && $remotePaymentId !== null && $current->provider_payment_id !== $remotePaymentId)
                || $current->amount !== $order->total, 422);

            $canAuthenticate = $order->status === OrderStatus::Pending && $order->expires_at->isFuture();
            if ($this->isStale($current, $status, $updatedAt)) {
                return [$current, false];
            }

            $current->provider_order_id = $id;
            $current->provider_payment_id ??= $remotePaymentId;
            $current->provider_status = $payload['status'];
            $current->provider_detail = $detail;
            $current->provider_updated_at = $updatedAt ?? $current->provider_updated_at;

            $current->status = $status;
            if ($status === PaymentStatus::Approved && $current->applied_at === null && $current->refund_key === null) {
                if ($this->orders->confirmPaid($order)) {
                    $current->applied_at = now();
                } else {
                    $current->refund_key = Str::uuid()->toString();
                }
            }

            $current->refunded_amount = match ($status) {
                PaymentStatus::Refunded => $current->amount,
                PaymentStatus::PartiallyRefunded => max($current->refunded_amount, $this->refundedAmount($payload, $current->amount)),
                default => $current->refunded_amount,
            };

            if ($current->refund_key !== null && $status === PaymentStatus::Approved) {
                $current->status = PaymentStatus::RefundPending;
            }

            $current->save();

            return [$current, $canAuthenticate];
        }, attempts: 3);

        return [
            'attempt' => $payment,
            'challenge' => $canAuthenticate && $payment->status === PaymentStatus::Pending && $payment->provider_detail === 'pending_challenge'
                ? $this->challengeUrl(data_get($transaction, 'payment_method.transaction_security.url')) : null,
        ];
    }

    private function updatedAt(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/\A[0-9T:.\-+Z]{20,40}\z/', $value) !== 1) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->utc()->format('Y-m-d\TH:i:s.u\Z');
        } catch (InvalidFormatException) {
            return null;
        }
    }

    private function isStale(PaymentAttempt $payment, PaymentStatus $next, ?string $updatedAt): bool
    {
        if ($updatedAt !== null && $payment->provider_updated_at !== null && strcmp($updatedAt, $payment->provider_updated_at) < 0) {
            return true;
        }

        return $payment->status === PaymentStatus::Refunded
            || ($payment->status === PaymentStatus::PartiallyRefunded && $next === PaymentStatus::Approved)
            || ($payment->status->permitsNewAttempt() && $next === PaymentStatus::Pending)
            || (($payment->applied_at !== null || $payment->refund_key !== null)
                && ($next->permitsNewAttempt() || $next === PaymentStatus::Pending));
    }

    /** @param array<string, mixed> $payload */
    private function remoteStatus(array $payload): PaymentStatus
    {
        return match ([$payload['status'] ?? '', $payload['status_detail'] ?? '']) {
            ['processed', 'accredited'] => PaymentStatus::Approved,
            ['processed', 'partially_refunded'] => PaymentStatus::PartiallyRefunded,
            ['refunded', 'refunded'] => PaymentStatus::Refunded,
            ['canceled', 'expired'], ['failed', 'expired'] => PaymentStatus::Expired,
            default => match ($payload['status'] ?? '') {
                'created', 'processing', 'action_required' => PaymentStatus::Pending,
                'failed' => PaymentStatus::Rejected,
                'canceled' => PaymentStatus::Cancelled,
                'charged_back' => PaymentStatus::Disputed,
                default => PaymentStatus::Review,
            },
        };
    }

    private function amount(mixed $value): ?int
    {
        return (is_string($value) || is_int($value))
            && preg_match('/\A[0-9]{1,13}(?:\.[0-9]{1,2})?\z/', (string) $value) === 1
            ? QuotePurchase::cents((string) $value) : null;
    }

    /** @param array<string, mixed> $payload */
    private function refundedAmount(array $payload, int $total): int
    {
        $reported = $this->amount($payload['total_refunded_amount'] ?? null);
        if ($reported !== null) {
            return min($total, $reported);
        }

        $sum = 0;
        foreach (data_get($payload, 'transactions.refunds', []) as $refund) {
            if (in_array($refund['status'] ?? null, ['processed', 'approved', 'refunded'], true)) {
                $sum += $this->amount($refund['amount'] ?? null) ?? 0;
            }
        }

        return min($total, $sum);
    }

    private function challengeUrl(mixed $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }
        $parts = parse_url($url);
        if ($parts === false || ($parts['scheme'] ?? '') !== 'https'
            || ! in_array($parts['host'] ?? '', ['www.mercadopago.com', 'www.mercadopago.com.pe'], true)
            || isset($parts['port']) || isset($parts['user']) || isset($parts['pass'])
            || ! str_starts_with($parts['path'] ?? '', '/auth/card/validation/pages/remedies/')) {
            return null;
        }

        return $url;
    }
}
