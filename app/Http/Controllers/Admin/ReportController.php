<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Reports\SalesReport;
use App\Models\Category;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController
{
    public function index(Request $request, SalesReport $report): Response
    {
        $filters = $report->filters($request);

        return Inertia::render('admin/reports', [
            'filters' => $filters,
            'sales' => $report->summary($filters),
            'rows' => $report->rows($filters)->orderByDesc('o.id')->paginate(20)->withQueryString()->through(fn ($row): array => [
                ...(array) $row,
                'created_at' => CarbonImmutable::parse($row->created_at, 'UTC')->toIso8601String(),
                'paid_at' => $row->paid_at ? CarbonImmutable::parse($row->paid_at, 'UTC')->toIso8601String() : null,
                'gross' => (int) $row->gross,
                'refunded' => (int) $row->refunded,
                'total' => (int) $row->total,
            ]),
            'categories' => Category::query()->select('id', 'name')->union(
                DB::table('order_lines')->whereNotNull('category_id')->selectRaw('category_id as id, max(category_name) as name')->groupBy('category_id')
            )->orderBy('name')->get()->unique('id')->values(),
            'products' => Product::query()->select('id', 'name', 'sku')->orderBy('name')->get(),
        ]);
    }

    public function export(Request $request, SalesReport $report): StreamedResponse
    {
        $filters = $report->filters($request);

        return response()->streamDownload(function () use ($report, $filters): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Pedido', 'Fecha Lima', 'Estado', 'Total pedido PEN', 'Ámbito de pago', 'Fecha de acreditación Lima',
                'Acreditado PEN', 'Reembolsado PEN', 'Neto PEN'], ',', '"', '');
            foreach ($report->rows($filters)->lazyByIdDesc(500, 'o.id', 'id') as $row) {
                fputcsv($out, [
                    $this->safeCell($row->code),
                    CarbonImmutable::parse($row->created_at, 'UTC')->tz('America/Lima')->format('Y-m-d H:i:s'),
                    $row->status,
                    $this->decimal((int) $row->total),
                    $filters['environment'],
                    $row->paid_at ? CarbonImmutable::parse($row->paid_at, 'UTC')->tz('America/Lima')->format('Y-m-d H:i:s') : '',
                    $this->decimal((int) $row->gross), $this->decimal((int) $row->refunded),
                    $this->decimal((int) $row->gross - (int) $row->refunded),
                ], ',', '"', '');
            }
            fclose($out);
        }, 'ventas-'.$filters['from'].'-'.$filters['to'].'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function decimal(int $amount): string
    {
        return number_format($amount / 100, 2, '.', '');
    }

    private function safeCell(string $cell): string
    {
        return preg_match('/^[\s\x00-\x1f]*[=+@-]|^[\t\r\n]/', $cell) === 1 ? "'".$cell : $cell;
    }
}
