<?php

namespace App\Actions\Predictive;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Support\LocalDemo;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PredictiveDataset
{
    public const TIMEZONE = 'America/Lima';

    public static function source(): string
    {
        if (DB::connection()->getDatabaseName() !== LocalDemo::DATABASE) {
            return 'real';
        }

        if (! LocalDemo::active()) {
            throw new RuntimeException('La base de demostración requiere el entorno local aislado.');
        }

        return 'demo';
    }

    /** @return array<string, mixed> */
    public function export(): array
    {
        $source = self::source();
        $date = CarbonImmutable::now(self::TIMEZONE)->startOfDay();
        $start = $date->subDays(365);
        $cutoff = $date->subDay()->toDateString();

        if ($source === 'demo') {
            $history = DB::table('predictive_demo_days')->whereBetween('day', [$start->toDateString(), $cutoff]);
            $sales = (clone $history)->select('day')->selectRaw('sum(sales) as value')->groupBy('day')->get();
            $revenue = (clone $history)->select('day')->selectRaw('sum(revenue) as value')->groupBy('day')->get();
            $units = $this->demoUnits($history, 'product_id');
            $categoryUnits = $this->demoUnits($history, 'category_id');
        } else {
            $applied = DB::table('payment_attempts as p')
                ->where('p.environment', 'production')
                ->where('p.applied_at', '>=', $start->utc())
                ->where('p.applied_at', '<', $date->utc());
            $day = DB::connection()->getDriverName() === 'pgsql'
                ? "date(p.applied_at at time zone 'America/Lima')" : "date(p.applied_at, '-5 hours')";

            $sales = (clone $applied)->selectRaw($day.' as day, count(distinct p.order_id) as value')->groupBy('day')->get();
            $revenue = (clone $applied)->selectRaw($day.' as day, sum(p.amount) as value')->groupBy('day')->get();
            $lines = $applied->join('order_lines as line', 'line.order_id', '=', 'p.order_id');
            $units = $this->actualUnits($lines, $day, 'product_id');
            $categoryUnits = $this->actualUnits($lines, $day, 'category_id');
        }

        $series = [$this->series('sales', 0, $sales), $this->series('revenue', 0, $revenue)];
        foreach (Product::query()->where('status', ProductStatus::Active)->orderBy('id')->pluck('id') as $id) {
            $series[] = $this->series('product', $id, $units->get($id, collect()));
        }
        foreach (Category::query()->orderBy('id')->pluck('id') as $id) {
            $series[] = $this->series('category', $id, $categoryUnits->get($id, collect()));
        }

        return ['source' => $source, 'as_of' => $cutoff, 'series' => $series];
    }

    /** @return Collection<int|string, Collection<int, \stdClass>> */
    private function demoUnits(Builder $history, string $group): Collection
    {
        return (clone $history)->select('day', $group)->selectRaw('sum(units) as value')
            ->groupBy('day', $group)->get()->groupBy($group);
    }

    /**
     * @param  literal-string  $day
     * @return Collection<int|string, Collection<int, \stdClass>>
     */
    private function actualUnits(Builder $lines, string $day, string $group): Collection
    {
        return (clone $lines)->whereNotNull('line.'.$group)->select('line.'.$group)
            ->selectRaw($day.' as day, sum(line.quantity) as value')
            ->groupBy('day', 'line.'.$group)->get()->groupBy($group);
    }

    /**
     * @param  iterable<\stdClass>  $rows
     * @return array<string, mixed>
     */
    private function series(string $scope, int $id, iterable $rows): array
    {
        $records = [];
        foreach ($rows as $row) {
            $records[] = ['date' => $row->day, 'value' => (int) $row->value];
        }

        return ['scope' => $scope, 'entity_id' => $id, 'records' => $records];
    }
}
