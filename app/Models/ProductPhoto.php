<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['path', 'position'])]
#[Hidden(['path'])]
class ProductPhoto extends Model
{
    public $timestamps = false;
}
