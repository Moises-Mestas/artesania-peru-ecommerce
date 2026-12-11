<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'logo_path', 'email', 'phone', 'location', 'about', 'instagram', 'facebook', 'tiktok',
    'purchase_policy', 'returns_policy', 'privacy_policy'])]
class BusinessSetting extends Model
{
    public const STORE = 1;

    public static function current(): self
    {
        return self::query()->findOrFail(self::STORE);
    }

    /** @return array<string, mixed> */
    public function storefront(): array
    {
        return [
            ...$this->only(['name', 'email', 'phone', 'location', 'instagram', 'facebook', 'tiktok']),
            'logo_url' => $this->logo_path === null ? null : route('shop.business.logo', [
                'v' => hash('sha256', $this->logo_path),
            ], absolute: false),
            'has_policies' => filled($this->purchase_policy) || filled($this->returns_policy) || filled($this->privacy_policy),
        ];
    }
}
