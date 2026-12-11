<?php

namespace App\Models;

use App\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Query\Grammars\PostgresGrammar;

/**
 * @property ProductStatus $status
 * @property string $price
 * @property string|null $promotional_price
 * @property-read int $available_stock
 */
#[Fillable(['name', 'sku', 'description', 'category_id', 'price', 'promotional_price', 'status', 'featured'])]
class Product extends Model
{
    protected $attributes = [
        'status' => ProductStatus::Draft->value,
        'featured' => false,
        'version' => 1,
        'minimum_stock' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'price' => 'decimal:2',
            'promotional_price' => 'decimal:2',
            'featured' => 'boolean',
            'version' => 'integer',
            'minimum_stock' => 'integer',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @param Builder<Product> $query */
    public function scopeSearch(Builder $query, string $search): void
    {
        $term = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        // The local PostgreSQL cluster uses C, which only folds ASCII case.
        $collation = $query->getQuery()->getGrammar() instanceof PostgresGrammar
            ? ' collate pg_catalog."und-x-icu"'
            : '';

        $query->where(function (Builder $query) use ($term, $collation): void {
            $query->whereRaw("lower(products.name{$collation}) like lower(?{$collation}) escape '!'", [$term])
                ->orWhereRaw("lower(products.sku) like lower(?) escape '!'", [$term]);
        });
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('id');
    }

    /** @return HasMany<InventoryItem, $this> */
    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    /** @return HasMany<ProductPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(ProductPhoto::class)->orderBy('position');
    }

    /** @return HasOne<ProductPhoto, $this> */
    public function primaryPhoto(): HasOne
    {
        return $this->hasOne(ProductPhoto::class)->where('position', 0);
    }
}
