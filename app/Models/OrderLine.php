<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['inventory_reservation_id', 'name', 'sku', 'variant', 'quantity', 'normal_price', 'unit_price',
    'product_id', 'category_id', 'category_name'])]
class OrderLine extends Model
{
    public $timestamps = false;

    /** @return BelongsTo<InventoryReservation, $this> */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(InventoryReservation::class, 'inventory_reservation_id');
    }
}
