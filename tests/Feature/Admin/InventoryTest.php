<?php

namespace Tests\Feature\Admin;

use App\Actions\Catalog\SaveProduct;
use App\Actions\Inventory\ManageStock;
use App\Enums\InventoryMovementType;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_can_view_and_change_inventory(): void
    {
        $product = $this->product();
        $item = $product->inventoryItems()->sole();

        $this->get(route('admin.inventory.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.inventory.show', $product))->assertForbidden();
        $this->post(route('admin.inventory.movement', $item), $this->movement('entry', 5))->assertForbidden();
        $this->patch(route('admin.inventory.minimum', $product), ['minimum_stock' => 4])->assertForbidden();
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_entries_exits_and_count_adjustments_keep_an_auditable_history(): void
    {
        $user = User::factory()->administrator()->create(['name' => 'Responsable de almacén']);
        $product = $this->product();
        $item = $product->inventoryItems()->sole();
        $this->actingAs($user);

        $entry = $this->movement('entry', 12, 'Recepción del taller');
        $this->post(route('admin.inventory.movement', $item), $entry)->assertSessionHasNoErrors();
        $this->post(route('admin.inventory.movement', $item), $entry)->assertSessionHasNoErrors();
        $this->post(route('admin.inventory.movement', $item), [...$entry, 'quantity' => 13])->assertSessionHasErrors('request_id');
        $this->post(route('admin.inventory.movement', $item), $this->movement('exit', 3))->assertSessionHasNoErrors();
        $this->post(route('admin.inventory.movement', $item), $this->movement('adjustment', 7, 'Conteo de cierre'))->assertSessionHasNoErrors();

        $this->assertSame(7, $item->refresh()->available());
        $this->assertDatabaseCount('inventory_movements', 3);
        $this->assertDatabaseHas('inventory_movements', [
            'request_id' => $entry['request_id'],
            'user_id' => $user->id,
            'responsible' => $user->name,
            'quantity_delta' => 12,
            'reason' => 'Recepción del taller',
        ]);
        $this->get(route('admin.inventory.show', $product))
            ->assertInertia(fn (Assert $page) => $page->component('admin/inventory/show')
                ->where('items.0.available', 7)
                ->has('movements.data', 3)
                ->where('movements.data.0.quantity_delta', -2)
                ->where('movements.data.0.reason', 'Conteo de cierre')
                ->where('movements.data.0.responsible', $user->name)
                ->has('movements.data.0.created_at'));
    }

    public function test_rejected_exits_leave_the_stock_and_the_ledger_unchanged(): void
    {
        $user = User::factory()->administrator()->create();
        $product = $this->product();
        $item = $product->inventoryItems()->sole();
        $stock = app(ManageStock::class);
        $stock->move($item, InventoryMovementType::Entry, 5, 'Entrada', $user, Str::uuid()->toString());
        $stock->move($item, InventoryMovementType::Exit, 4, 'Primera salida', $user, Str::uuid()->toString());

        $this->actingAs($user)
            ->post(route('admin.inventory.movement', $item), $this->movement('exit', 4))
            ->assertSessionHasErrors('quantity');

        $this->assertSame(1, $item->refresh()->available());
        $this->assertDatabaseCount('inventory_movements', 2);

        if (DB::getDriverName() === 'pgsql') {
            try {
                DB::transaction(fn () => DB::table('inventory_items')->where('id', $item->id)->update(['on_hand' => -1]));
                $this->fail('PostgreSQL must reject a negative balance.');
            } catch (QueryException $exception) {
                $this->assertSame('23514', $exception->getCode());
            }

            $this->assertSame(1, $item->refresh()->available());
        }
    }

    public function test_reservations_protect_stock_and_release_is_idempotent(): void
    {
        $user = User::factory()->administrator()->create();
        $item = $this->product()->inventoryItems()->sole();
        $stock = app(ManageStock::class);
        $stock->move($item, InventoryMovementType::Entry, 10, 'Entrada', $user, Str::uuid()->toString());

        $reference = Str::uuid()->toString();
        $reservation = $stock->reserve($item, 6, $reference);
        $retry = $stock->reserve($item, 6, $reference);
        $this->assertSame($reservation->id, $retry->id);
        $this->assertSame(4, $item->refresh()->available());

        try {
            $stock->reserve($item, 5, Str::uuid()->toString());
            $this->fail('The second reservation exceeds the available stock.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertDatabaseCount('inventory_reservations', 1);
        $this->actingAs($user)->post(route('admin.inventory.movement', $item), $this->movement('adjustment', 5))
            ->assertSessionHasErrors('quantity');

        $stock->release($item, $reference);
        $stock->release($item, $reference);
        $this->assertSame(10, $item->refresh()->available());
        $this->assertNotNull($reservation->refresh()->released_at);
        $this->assertDatabaseCount('inventory_movements', 3);
        $this->assertDatabaseHas('inventory_movements', ['type' => 'release', 'quantity_delta' => 0, 'reserved_delta' => -6]);
    }

    public function test_variant_balances_are_independent_and_catalog_edits_preserve_history(): void
    {
        $user = User::factory()->administrator()->create();
        $product = $this->product(variants: [['color' => 'Azul'], ['color' => 'Verde']]);
        [$blue, $green] = $product->inventoryItems()->orderBy('id')->get()->all();

        $this->assertNotNull($blue->variant_id);
        $this->assertNotNull($green->variant_id);
        $this->actingAs($user)
            ->post(route('admin.inventory.movement', $blue), $this->movement('entry', 8))
            ->assertSessionHasNoErrors();
        $this->assertSame(0, $green->refresh()->available());

        $data = $this->productData($product->category_id, $product->sku);
        $this->put(route('admin.products.update', $product), [
            ...$data, 'version' => $product->version, 'variants' => [['id' => $green->variant_id, 'color' => 'Verde']],
        ])->assertSessionHasErrors('variants');

        $this->assertSame(8, $blue->refresh()->available());
        $this->assertDatabaseCount('product_variants', 2);
        $this->assertDatabaseCount('inventory_movements', 1);

        $this->put(route('admin.products.update', $product), [
            ...$data, 'version' => $product->version, 'variants' => [['id' => $blue->variant_id, 'color' => 'Azul oscuro']],
        ])->assertSessionHasNoErrors();

        $this->assertSame($blue->id, $product->inventoryItems()->sole()->id);
        $this->assertSame(8, $blue->refresh()->on_hand);
        $this->assertModelMissing($green);
    }

    public function test_a_product_with_a_general_balance_cannot_switch_to_variants(): void
    {
        $user = User::factory()->administrator()->create();
        $product = $this->product();
        $item = $product->inventoryItems()->sole();
        $this->actingAs($user)
            ->post(route('admin.inventory.movement', $item), $this->movement('entry', 3))
            ->assertSessionHasNoErrors();

        $this->put(route('admin.products.update', $product), [
            ...$this->productData($product->category_id, $product->sku),
            'version' => $product->version,
            'variants' => [['color' => 'Azul']],
        ])->assertSessionHasErrors('variants');

        $this->assertDatabaseCount('product_variants', 0);
        $this->assertSame(3, $item->refresh()->available());
    }

    public function test_inventory_filters_and_dashboard_use_real_available_stock(): void
    {
        $user = User::factory()->administrator()->create();
        $category = Category::create(['name' => 'Textiles']);
        $product = $this->product($category, 'TELAR-01', [['size' => 'Mediano'], ['size' => 'Grande']]);
        [$medium, $large] = $product->inventoryItems()->orderBy('id')->get()->all();
        $stock = app(ManageStock::class);
        $stock->move($medium, InventoryMovementType::Entry, 5, 'Entrada', $user, Str::uuid()->toString());
        $stock->move($large, InventoryMovementType::Entry, 2, 'Entrada', $user, Str::uuid()->toString());
        $stock->reserve($medium, 3, Str::uuid()->toString());

        $this->actingAs($user)->patch(route('admin.inventory.minimum', $product), ['minimum_stock' => 4])
            ->assertSessionHasNoErrors();

        foreach (range(1, 16) as $number) {
            $this->product($category, 'TELAR-AGOTADO-'.$number);
        }

        $this->get(route('admin.inventory.index', ['q' => 'telar-01', 'level' => 'low', 'category_id' => $category->id]))
            ->assertInertia(fn (Assert $page) => $page->component('admin/inventory/index')
                ->where('products.total', 1)
                ->where('products.data.0.available', 4)
                ->where('products.data.0.minimum_stock', 4));
        $this->get(route('admin.inventory.index', ['level' => 'exhausted', 'page' => 2]))
            ->assertInertia(fn (Assert $page) => $page->where('products.total', 16)->has('products.data', 1));
        $this->get(route('admin.dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('inventory.available', 4)
                ->where('inventory.low', 1)->where('inventory.exhausted', 16));
    }

    /** @param list<array<string, string>> $variants */
    private function product(?Category $category = null, string $sku = 'ART-01', array $variants = []): Product
    {
        $category ??= Category::create(['name' => 'Artesanías']);

        return app(SaveProduct::class)->handle(null, [...$this->productData($category->id, $sku), 'variants' => $variants]);
    }

    /** @return array<string, mixed> */
    private function productData(int $categoryId, string $sku): array
    {
        return ['category_id' => $categoryId, 'sku' => $sku, 'name' => 'Pieza artesanal', 'price' => '28.00', 'status' => 'draft'];
    }

    /** @return array<string, mixed> */
    private function movement(string $type, int $quantity, string $reason = 'Movimiento de almacén'): array
    {
        return ['type' => $type, 'quantity' => $quantity, 'reason' => $reason, 'request_id' => Str::uuid()->toString()];
    }
}
