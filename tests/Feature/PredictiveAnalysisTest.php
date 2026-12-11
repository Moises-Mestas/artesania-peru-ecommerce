<?php

namespace Tests\Feature;

use App\Actions\Catalog\SaveProduct;
use App\Actions\Inventory\ManageStock;
use App\Actions\Predictive\PredictiveDataset;
use App\Enums\InventoryMovementType;
use App\Models\Category;
use App\Models\DeliveryMethod;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\PredictiveDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class PredictiveAnalysisTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_can_access_forecasts_and_demo_history_is_rejected_here(): void
    {
        $url = route('admin.predictive.index');
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->administrator()->create())->get($url)
            ->assertInertia(fn (Assert $page) => $page->component('admin/predictive-analysis')
                ->where('source', 'real')->where('run', null)->where('sales', null));
        $this->getJson($url.'?scope=sales&entity_id=0')->assertUnprocessable()->assertJsonValidationErrors(['scope', 'entity_id']);
        $this->get($url.'?entity_id=9999')->assertNotFound();

        config(['app.demo' => true]);
        $this->assertSame('real', PredictiveDataset::source());
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('artesania_demo');
        (new PredictiveDemoSeeder)->run();
    }

    public function test_dataset_uses_completed_lima_days_and_only_applied_production_payments(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-12 09:00:00', 'UTC'));
        $product = $this->product();
        $historicalCategory = $product->category_id;
        $customer = User::factory()->create();
        $method = DeliveryMethod::create(['type' => 'pickup', 'name' => 'Recojo', 'active' => true, 'fee' => 0]);
        $token = Str::uuid()->toString();
        $order = Order::create([
            'user_id' => $customer->id, 'checkout_token' => $token, 'code' => 'PRED-001',
            'status' => 'confirmed', 'delivery_method_id' => $method->id, 'delivery_type' => 'pickup',
            'delivery_name' => 'Recojo', 'recipient' => $customer->name, 'email' => $customer->email, 'phone' => '999 111 222',
            'subtotal' => 5000, 'shipping' => 0, 'discount' => 0, 'total' => 5000, 'expires_at' => now()->addMinutes(30),
        ]);
        $reservation = $product->inventoryItems()->sole()->reservations()->create(['reference' => $token, 'quantity' => 2]);
        $order->lines()->create([
            'inventory_reservation_id' => $reservation->id, 'name' => $product->name, 'sku' => $product->sku,
            'quantity' => 2, 'normal_price' => 2500, 'unit_price' => 2500,
            'product_id' => $product->id, 'category_id' => $historicalCategory, 'category_name' => 'Cerámica',
        ]);
        $newCategory = Category::create(['name' => 'Otra categoría']);
        $product->update(['category_id' => $newCategory->id]);

        foreach ([
            ['production', '2026-12-12 04:59:59', 'approved'],
            ['production', '2026-12-12 05:00:00', 'approved'],
            ['sandbox', '2026-12-12 04:40:00', 'approved'],
            ['production', null, 'rejected'],
        ] as [$environment, $appliedAt, $status]) {
            DB::table('payment_attempts')->insert([
                'order_id' => $order->id, 'reference' => (string) Str::uuid(), 'client_key' => (string) Str::uuid(),
                'status' => $status, 'method' => 'visa', 'amount' => 5000, 'currency' => 'PEN',
                'environment' => $environment, 'applied_at' => $appliedAt,
            ]);
        }

        $result = app(PredictiveDataset::class)->export();
        $this->assertSame('2026-12-11', $result['as_of']);
        $series = collect($result['series'])->keyBy(fn (array $item): string => $item['scope'].':'.$item['entity_id']);
        $this->assertSame([['date' => '2026-12-11', 'value' => 1]], $series['sales:0']['records']);
        $this->assertSame([['date' => '2026-12-11', 'value' => 5000]], $series['revenue:0']['records']);
        $this->assertSame([['date' => '2026-12-11', 'value' => 2]], $series['product:'.$product->id]['records']);
        $this->assertSame([['date' => '2026-12-11', 'value' => 2]], $series['category:'.$historicalCategory]['records']);
        $this->assertSame([], $series['category:'.$newCategory->id]['records']);
        $this->assertDatabaseCount('predictive_demo_days', 0);
    }

    public function test_stock_advice_uses_available_units_and_leaves_inventory_untouched(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-12 09:00:00', 'UTC'));
        $product = $this->product();
        $item = $product->inventoryItems()->sole();
        $admin = User::factory()->administrator()->create();
        $this->actingAs($admin)->patch(route('admin.inventory.minimum', $product), ['minimum_stock' => 3])->assertSessionHasNoErrors();
        $inventory = app(ManageStock::class);
        $inventory->move($item, InventoryMovementType::Entry, 9, 'Ingreso', $admin, (string) Str::uuid());
        $inventory->reserve($item, 2, (string) Str::uuid(), $admin);
        $runId = DB::table('predictive_runs')->insertGetId([
            'source' => 'real', 'as_of' => '2026-12-11', 'trained_at' => now(), 'min_days' => 150, 'min_activity' => 20,
        ]);
        $future = array_map(fn (int $day): array => ['date' => now()->addDays($day)->toDateString(), 'value' => 2], range(0, 29));
        DB::table('predictive_series')->insert([
            ['predictive_run_id' => $runId, 'scope' => 'product', 'entity_id' => $product->id,
                'result' => json_encode(['status' => 'ready', 'future' => $future], JSON_THROW_ON_ERROR)],
            ['predictive_run_id' => $runId, 'scope' => 'category', 'entity_id' => $product->category_id,
                'result' => json_encode(['status' => 'insufficient', 'future' => []], JSON_THROW_ON_ERROR)],
        ]);

        $this->actingAs($admin)->get(route('admin.predictive.index'))->assertInertia(fn (Assert $page) => $page
            ->where('run.stale', false)->where('stock.available', 7)->where('stock.minimum', 3)
            ->where('stock.stockout', '2026-12-15')->where('stock.recommendation', 26));
        $this->get(route('admin.predictive.index', ['scope' => 'category', 'entity_id' => $product->category_id]))
            ->assertInertia(fn (Assert $page) => $page->where('demand.status', 'insufficient')->where('stock', null));
        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'on_hand' => 9, 'reserved' => 2]);
        $this->assertDatabaseCount('inventory_movements', 2);
    }

    private function product(): Product
    {
        return app(SaveProduct::class)->handle(null, [
            'category_id' => Category::create(['name' => 'Cerámica'])->id,
            'sku' => 'PRED-CER', 'name' => 'Vasija', 'price' => '25.00', 'status' => 'active', 'variants' => [],
        ]);
    }
}
