<?php

namespace App\Actions\Reports;

use App\Enums\OrderStatus;
use App\Support\LocalDemo;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SalesReport
{
    private const TIMEZONE = 'America/Lima';

    /** @return array{from:string,to:string,environment:string,status:?string,category_id:?int,product_id:?int} */
    public function filters(Request $request): array
    {
        $today = CarbonImmutable::now(self::TIMEZONE);
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'environment' => ['nullable', Rule::in(['production', 'sandbox'])],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'product_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $from = $data['from'] ?? $today->subDays(29)->toDateString();
        $to = $data['to'] ?? $today->toDateString();
        $start = CarbonImmutable::parse($from, self::TIMEZONE);
        if ($from < '2000-01-01' || $to > '2099-12-31' || $to < $from || $start->addDays(365)->toDateString() < $to) {
            throw ValidationException::withMessages(['from' => 'Selecciona un periodo válido de hasta 366 días.']);
        }

        return [
            'from' => $from, 'to' => $to, 'environment' => $data['environment'] ?? (LocalDemo::active() ? 'sandbox' : 'production'),
            'status' => $data['status'] ?? null,
            'category_id' => isset($data['category_id']) ? (int) $data['category_id'] : null,
            'product_id' => isset($data['product_id']) ? (int) $data['product_id'] : null,
        ];
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function summary(array $filters): array
    {
        [$start, $end] = $this->bounds($filters);
        $paid = $this->payments($filters);
        $orders = $this->orders($filters)->where('o.created_at', '>=', $start)->where('o.created_at', '<', $end);
        $statuses = $orders->select('o.status')->selectRaw('count(*) as count')->groupBy('o.status')->pluck('count', 'status');
        $date = DB::connection()->getDriverName() === 'pgsql'
            ? "date(p.applied_at at time zone 'America/Lima')" : "date(p.applied_at, '-5 hours')";
        $daily = (clone $paid)->selectRaw($date.' as day, count(*) as sales, sum(p.amount) as gross, sum(p.refunded_amount) as refunded')
            ->groupBy('day')->orderBy('day')->get()->keyBy('day');

        $series = [];
        for ($day = CarbonImmutable::parse($filters['from'], self::TIMEZONE); $day->toDateString() <= $filters['to']; $day = $day->addDay()) {
            $key = $day->toDateString();
            $row = $daily->get($key);
            $series[] = ['date' => $key, 'sales' => (int) ($row->sales ?? 0),
                'net' => (int) ($row->gross ?? 0) - (int) ($row->refunded ?? 0)];
        }

        $top = $paid->join('order_lines as l', 'o.id', '=', 'l.order_id')
            ->whereColumn('p.refunded_amount', '<', 'p.amount')
            ->whereNotIn('p.status', ['refunded', 'disputed']);
        $this->lines($top, $filters, 'l');

        return [
            'orders' => (int) $statuses->sum(), 'statuses' => $statuses->map(fn ($value) => (int) $value),
            'sales' => (int) $daily->sum('sales'), 'gross' => (int) $daily->sum('gross'),
            'refunded' => (int) $daily->sum('refunded'), 'net' => array_sum(array_column($series, 'net')),
            'series' => $series,
            'top' => $top->leftJoin('products as current_product', 'l.product_id', '=', 'current_product.id')
                ->selectRaw('coalesce(current_product.sku, max(l.sku)) as sku, coalesce(current_product.name, max(l.name)) as name, sum(l.quantity) as units')
                ->groupBy('l.product_id', 'current_product.sku', 'current_product.name')->orderByDesc('units')->orderBy('sku')->limit(8)->get()
                ->map(fn ($row): array => ['sku' => $row->sku, 'name' => $row->name, 'units' => (int) $row->units]),
        ];
    }

    /** @param array<string, mixed> $filters */
    public function rows(array $filters): Builder
    {
        [$start, $end] = $this->bounds($filters);
        $payments = $this->payments($filters)->select('p.order_id')
            ->selectRaw('max(p.applied_at) as paid_at, sum(p.amount) as gross, sum(p.refunded_amount) as refunded')
            ->groupBy('p.order_id');

        return $this->orders($filters)->leftJoinSub($payments, 'payment_totals', 'o.id', '=', 'payment_totals.order_id')
            ->where(fn (Builder $query) => $query->where(
                fn (Builder $created) => $created->where('o.created_at', '>=', $start)->where('o.created_at', '<', $end)
            )->orWhereNotNull('payment_totals.order_id'))
            ->select('o.id', 'o.code', 'o.status', 'o.created_at', 'o.total', 'payment_totals.paid_at')
            ->selectRaw('coalesce(payment_totals.gross, 0) as gross, coalesce(payment_totals.refunded, 0) as refunded');
    }

    /** @param array<string, mixed> $filters */
    private function payments(array $filters): Builder
    {
        [$start, $end] = $this->bounds($filters);

        return $this->orders($filters)->join('payment_attempts as p', 'o.id', '=', 'p.order_id')
            ->where('p.environment', $filters['environment'])->where('p.applied_at', '>=', $start)->where('p.applied_at', '<', $end);
    }

    /** @param array<string, mixed> $filters */
    private function orders(array $filters): Builder
    {
        $orders = DB::table('orders as o');
        if ($filters['status'] !== null) {
            $orders->where('o.status', $filters['status']);
        }
        if ($filters['product_id'] !== null || $filters['category_id'] !== null) {
            $orders->whereExists(function (Builder $match) use ($filters): void {
                $match->selectRaw('1')->from('order_lines as line')->whereColumn('line.order_id', 'o.id');
                $this->lines($match, $filters, 'line');
            });
        }

        return $orders;
    }

    /** @param array<string, mixed> $filters */
    private function lines(Builder $query, array $filters, string $table): void
    {
        foreach (['product_id', 'category_id'] as $filter) {
            if ($filters[$filter] !== null) {
                $query->where($table.'.'.$filter, $filters[$filter]);
            }
        }
    }

    /** @param array<string, mixed> $filters
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private function bounds(array $filters): array
    {
        return [
            CarbonImmutable::parse($filters['from'], self::TIMEZONE)->utc(),
            CarbonImmutable::parse($filters['to'], self::TIMEZONE)->addDay()->utc(),
        ];
    }
}
