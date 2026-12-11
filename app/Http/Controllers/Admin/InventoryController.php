<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Inventory\InventoryOverview;
use App\Actions\Inventory\ManageStock;
use App\Enums\InventoryMovementType;
use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'level' => ['nullable', Rule::in(['low', 'exhausted', 'normal'])],
        ]);

        $products = InventoryOverview::products()->select('products.*')
            ->selectRaw(InventoryOverview::AVAILABLE.' as available_stock')
            ->withCasts(['available_stock' => 'integer'])
            ->with('category:id,name')->withCount('variants');

        if (filled($filters['q'] ?? null)) {
            $products->search($filters['q']);
        }

        if (filled($filters['category_id'] ?? null)) {
            $products->where('products.category_id', $filters['category_id']);
        }

        if (filled($filters['level'] ?? null)) {
            $products->whereRaw(match ($filters['level']) {
                'low' => InventoryOverview::LOW_STOCK,
                'exhausted' => InventoryOverview::OUT_OF_STOCK,
                default => InventoryOverview::AVAILABLE.' > products.minimum_stock',
            });
        }

        return Inertia::render('admin/inventory/index', [
            'products' => $products->orderBy('products.name')->orderBy('products.id')->paginate(15)->withQueryString()
                ->through(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'category' => $product->category?->name,
                    'available' => $product->available_stock,
                    'minimum_stock' => $product->minimum_stock,
                    'variants_count' => $product->variants_count,
                ]),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function show(Product $product): Response
    {
        $items = $product->inventoryItems()->with('variant')->orderBy('id')->get();
        $byVariant = $product->variants()->exists();

        $movements = InventoryMovement::query()
            ->whereIn('inventory_item_id', $items->modelKeys())
            ->with('item.variant')->latest('id')->paginate(15)
            ->through(fn (InventoryMovement $movement): array => [
                'id' => $movement->id,
                'item' => $movement->item?->label(),
                'type' => $movement->type->value,
                'quantity_delta' => $movement->quantity_delta,
                'reserved_delta' => $movement->reserved_delta,
                'on_hand_after' => $movement->on_hand_after,
                'reserved_after' => $movement->reserved_after,
                'reason' => $movement->reason,
                'responsible' => $movement->responsible,
                'created_at' => $movement->created_at->toISOString(),
            ]);

        return Inertia::render('admin/inventory/show', [
            'product' => $product->only(['id', 'name', 'sku', 'minimum_stock']),
            'items' => $items->filter(fn (InventoryItem $item): bool => ! $byVariant || $item->variant_id !== null)
                ->values()->map(fn (InventoryItem $item): array => [
                    'id' => $item->id,
                    'label' => $item->label(),
                    'on_hand' => $item->on_hand,
                    'reserved' => $item->reserved,
                    'available' => $item->available(),
                ]),
            'movements' => $movements,
        ]);
    }

    public function minimum(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate(['minimum_stock' => ['required', 'integer', 'min:0', 'max:'.ManageStock::MAX_QUANTITY]]);

        Product::query()->whereKey($product->id)->update(['minimum_stock' => (int) $data['minimum_stock']]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Stock mínimo guardado.']);

        return back(fallback: route('admin.inventory.show', $product));
    }

    public function movement(Request $request, InventoryItem $item, ManageStock $stock): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['entry', 'exit', 'adjustment'])],
            'quantity' => ['required', 'integer', 'min:0', 'max:'.ManageStock::MAX_QUANTITY],
            'reason' => ['required', 'string', 'max:400'],
            'request_id' => ['required', 'uuid'],
        ], [], ['quantity' => 'cantidad', 'type' => 'tipo', 'reason' => 'motivo']);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $stock->move($item, InventoryMovementType::from($data['type']), (int) $data['quantity'], $data['reason'], $user, $data['request_id']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Movimiento registrado.']);

        return back(fallback: route('admin.inventory.show', $item->product_id));
    }
}
