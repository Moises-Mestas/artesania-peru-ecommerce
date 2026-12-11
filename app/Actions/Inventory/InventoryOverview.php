<?php

namespace App\Actions\Inventory;

use App\Models\InventoryItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

class InventoryOverview
{
    public const AVAILABLE = 'coalesce(inventory_totals.available, 0)';

    public const LOW_STOCK = self::AVAILABLE.' > 0 and '.self::AVAILABLE.' <= products.minimum_stock';

    public const OUT_OF_STOCK = self::AVAILABLE.' = 0';

    /** @return Builder<Product> */
    public static function products(): Builder
    {
        $totals = InventoryItem::query()->select('product_id')
            ->selectRaw('sum(on_hand - reserved) as available')
            ->groupBy('product_id');

        return Product::query()->leftJoinSub($totals, 'inventory_totals', 'products.id', '=', 'inventory_totals.product_id');
    }

    /** @return array{available: int, low: int, exhausted: int} */
    public static function counts(): array
    {
        $counts = self::products()->toBase()->selectRaw(
            'coalesce(sum('.self::AVAILABLE.'), 0) as available, '.
            'count(case when '.self::LOW_STOCK.' then 1 end) as low, '.
            'count(case when '.self::OUT_OF_STOCK.' then 1 end) as exhausted'
        )->first();

        return [
            'available' => (int) ($counts->available ?? 0),
            'low' => (int) ($counts->low ?? 0),
            'exhausted' => (int) ($counts->exhausted ?? 0),
        ];
    }
}
