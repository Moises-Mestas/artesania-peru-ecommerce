<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property OrderStatus $status
 * @property CarbonImmutable $expires_at
 */
#[Fillable(['user_id', 'checkout_token', 'code', 'status', 'delivery_method_id', 'delivery_type', 'delivery_name',
    'delivery_instructions', 'recipient', 'email', 'phone', 'address', 'subtotal', 'discount', 'shipping', 'total', 'expires_at'])]
#[Hidden(['checkout_token'])]
class Order extends Model
{
    public const LIST_COLUMNS = ['id', 'code', 'status', 'delivery_name', 'total', 'created_at'];

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** @return BelongsTo<User, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => OrderStatus::class, 'address' => 'array', 'expires_at' => 'immutable_datetime',
            'subtotal' => 'integer', 'discount' => 'integer', 'shipping' => 'integer', 'total' => 'integer'];
    }

    /** @return HasMany<OrderLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class);
    }

    /** @return HasMany<OrderEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->orderBy('id');
    }

    /** @return HasMany<PaymentAttempt, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class);
    }
}
