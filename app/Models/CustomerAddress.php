<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

#[Fillable(['user_id', 'street', 'district', 'province', 'region', 'reference'])]
class CustomerAddress extends Model
{
    /** @return array<string, mixed> */
    public static function validated(Request $request): array
    {
        return $request->validate([
            'street' => ['required', 'string', 'max:180'],
            'district' => ['required', 'string', 'max:80'],
            'province' => ['required', 'string', 'max:80'],
            'region' => ['required', 'string', 'max:80'],
            'reference' => ['nullable', 'string', 'max:180'],
        ], [], ['street' => 'dirección', 'district' => 'distrito', 'province' => 'provincia', 'region' => 'departamento']);
    }
}
