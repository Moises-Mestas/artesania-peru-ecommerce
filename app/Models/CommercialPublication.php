<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property PublicationStatus $status
 * @property PublicationType $type
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 */
#[Fillable(['type', 'status', 'title', 'description', 'link_url', 'image_alt', 'position', 'starts_at', 'ends_at'])]
#[Hidden(['image_path'])]
class CommercialPublication extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => PublicationType::class,
            'status' => PublicationStatus::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
        ];
    }

    /** @param Builder<CommercialPublication> $query */
    public function scopeVisible(Builder $query): void
    {
        $now = now();

        $query->where('status', PublicationStatus::Published)
            ->where(fn (Builder $window) => $window->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $window) => $window->whereNull('ends_at')->orWhere('ends_at', '>', $now));
    }
}
