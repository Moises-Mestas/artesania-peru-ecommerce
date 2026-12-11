<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Inventory\InventoryOverview;
use App\Actions\Predictive\PredictiveDataset;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PredictiveAnalysisController
{
    public function __invoke(Request $request): Response
    {
        $filters = $request->validate([
            'scope' => ['sometimes', 'in:product,category'],
            'entity_id' => ['sometimes', 'integer', 'min:1'],
        ]);
        $scope = $filters['scope'] ?? 'product';
        $products = Product::query()->where('status', ProductStatus::Active)->orderBy('name')->get(['id', 'name']);
        $categories = Category::query()->orderBy('name')->get(['id', 'name']);
        $options = $scope === 'product' ? $products : $categories;
        $selected = isset($filters['entity_id'])
            ? $options->firstWhere('id', (int) $filters['entity_id'])
            : $options->first();
        abort_if(isset($filters['entity_id']) && $selected === null, 404);

        $source = PredictiveDataset::source();
        $rows = DB::table('predictive_runs as run')
            ->join('predictive_series as series', 'series.predictive_run_id', '=', 'run.id')
            ->where('run.source', $source)
            ->where(fn ($query) => $query->whereIn('series.scope', ['sales', 'revenue'])
                ->orWhere(fn ($demand) => $demand->where('series.scope', $scope)->where('series.entity_id', $selected?->id)))
            ->get(['run.as_of', 'run.trained_at', 'run.min_days', 'run.min_activity', 'series.scope', 'series.result']);
        $run = $rows->first();
        $results = $rows->mapWithKeys(fn ($row): array => [$row->scope => json_decode($row->result, true, flags: JSON_THROW_ON_ERROR)]);
        $demand = $results->get($scope);
        $today = CarbonImmutable::now(PredictiveDataset::TIMEZONE);

        return Inertia::render('admin/predictive-analysis', [
            'source' => $source,
            'run' => $run === null ? null : [
                'as_of' => $run->as_of,
                'trained_at' => CarbonImmutable::parse($run->trained_at, 'UTC')->tz(PredictiveDataset::TIMEZONE)->format('Y-m-d H:i'),
                'min_days' => (int) $run->min_days,
                'min_activity' => (int) $run->min_activity,
                'stale' => $run->as_of < $today->subDay()->toDateString(),
            ],
            'scope' => $scope,
            'entity_id' => $selected?->id,
            'products' => $products,
            'categories' => $categories,
            'sales' => $results->get('sales'),
            'revenue' => $results->get('revenue'),
            'demand' => $demand,
            'stock' => $scope === 'product' && $selected !== null
                ? $this->stock($selected->id, $demand['future'] ?? [], $today->toDateString())
                : null,
        ]);
    }

    /**
     * @param  array<int, array{date: string, value: float}>  $future
     * @return array{available: int, minimum: int, stockout: ?string, monitored_until: ?string, recommendation: ?int}
     */
    private function stock(int $productId, array $future, string $today): array
    {
        $row = InventoryOverview::products()->where('products.id', $productId)->toBase()
            ->selectRaw('products.minimum_stock, '.InventoryOverview::AVAILABLE.' as available')->first();
        $available = (int) ($row->available ?? 0);
        $minimum = (int) ($row->minimum_stock ?? 0);
        $remaining = array_values(array_filter($future, fn (array $point): bool => $point['date'] >= $today));
        $stockout = $available === 0 ? $today : null;
        $consumption = 0;
        foreach ($remaining as $point) {
            $consumption += $point['value'];
            if ($stockout === null && $consumption >= $available) {
                $stockout = $point['date'];
            }
        }
        $fifteenDays = array_slice($remaining, 0, 15);

        return [
            'available' => $available,
            'minimum' => $minimum,
            'stockout' => $stockout,
            'monitored_until' => $remaining === [] ? null : $remaining[array_key_last($remaining)]['date'],
            'recommendation' => count($fifteenDays) < 15
                ? null : max(0, (int) ceil(array_sum(array_column($fifteenDays, 'value'))) + $minimum - $available),
        ];
    }
}
