<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(ProductVariant::OPTIONS)]
class ProductVariant extends Model
{
    public const OPTIONS = ['size', 'color', 'material', 'finish'];

    public function label(): string
    {
        return implode(' · ', array_filter($this->only(self::OPTIONS), filled(...))) ?: 'Variante #'.$this->id;
    }
}
