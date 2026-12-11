<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['type', 'name', 'instructions', 'fee', 'active'])]
class DeliveryMethod extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['fee' => 'integer', 'active' => 'boolean'];
    }
}
