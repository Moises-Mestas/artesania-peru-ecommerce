<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Inventory\InventoryOverview;
use App\Actions\Reports\SalesReport;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogDashboardController
{
    public function __invoke(Request $request, SalesReport $report): Response
    {
        $filters = $report->filters($request);

        return Inertia::render('admin/dashboard', [
            'stats' => [
                'products' => Product::query()->count(),
                'active' => Product::query()->where('status', ProductStatus::Active)->count(),
                'drafts' => Product::query()->where('status', ProductStatus::Draft)->count(),
                'categories' => Category::query()->count(),
            ],
            'inventory' => InventoryOverview::counts(),
            'movements' => InventoryMovement::query()->where('created_at', '>=', CarbonImmutable::parse($filters['from'], 'America/Lima')->utc())
                ->where('created_at', '<', CarbonImmutable::parse($filters['to'], 'America/Lima')->addDay()->utc())->count(),
            'filters' => $filters,
            'sales' => $report->summary($filters),
            'recentProducts' => Product::query()->latest('updated_at')->latest('id')->limit(5)
                ->get(['id', 'name', 'sku', 'status']),
        ]);
    }
}
