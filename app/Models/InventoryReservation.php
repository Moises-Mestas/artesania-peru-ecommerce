<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['reference', 'quantity'])]
class InventoryReservation extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['released_at' => 'immutable_datetime', 'consumed_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}
