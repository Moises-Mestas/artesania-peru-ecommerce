<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['status'])]
class OrderEvent extends Model
{
    public const UPDATED_AT = null;
}
