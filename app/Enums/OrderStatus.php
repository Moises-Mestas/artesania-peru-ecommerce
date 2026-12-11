<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending_payment';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case Shipped = 'shipped';
    case Ready = 'ready_for_pickup';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    /** @return list<self> */
    public function next(string $deliveryType): array
    {
        return match ($this) {
            self::Pending => [self::Cancelled],
            self::Confirmed => [self::Preparing],
            self::Preparing => [$deliveryType === 'pickup' ? self::Ready : self::Shipped],
            self::Ready, self::Shipped => [self::Delivered],
            default => [],
        };
    }
}
