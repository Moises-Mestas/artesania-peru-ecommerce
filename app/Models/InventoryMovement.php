<?php

namespace App\Models;

use App\Enums\InventoryMovementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property InventoryMovementType $type */
#[Fillable(['type', 'user_id', 'responsible', 'reason', 'request_id', 'inventory_reservation_id',
    'quantity_delta', 'reserved_delta', 'on_hand_after', 'reserved_after'])]
class InventoryMovement extends Model
{
    public const UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => InventoryMovementType::class];
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}
