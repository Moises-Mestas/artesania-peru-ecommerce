<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Submitting = 'submitting';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case RefundPending = 'refund_pending';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';
    case Disputed = 'disputed';
    case Review = 'review';

    public function permitsNewAttempt(): bool
    {
        return in_array($this, [self::Rejected, self::Expired, self::Cancelled], true);
    }

    public function hasFundsForDelivery(): bool
    {
        return in_array($this, [self::Approved, self::PartiallyRefunded], true);
    }
}
