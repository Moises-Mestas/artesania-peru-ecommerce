<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** @property PaymentStatus $status */
#[Fillable(['order_id', 'reference', 'client_key', 'status', 'method', 'amount', 'currency', 'provider_order_id',
    'provider_payment_id', 'provider_status', 'provider_detail', 'provider_updated_at', 'refunded_amount',
    'refund_key', 'applied_at', 'last_checked_at'])]
class PaymentAttempt extends Model
{
    /** @return array<string, mixed> */
    public function summary(bool $admin = false): array
    {
        $summary = $this->only(['id', 'status', 'method', 'amount', 'currency', 'refunded_amount', 'created_at']);

        if ($admin) {
            $summary += $this->only(['provider_order_id', 'provider_payment_id', 'provider_detail']);
        }

        return $summary;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => PaymentStatus::class, 'amount' => 'integer', 'refunded_amount' => 'integer',
            'applied_at' => 'immutable_datetime', 'last_checked_at' => 'immutable_datetime'];
    }
}
