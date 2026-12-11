<?php

namespace Tests\Feature;

use App\Actions\Catalog\SaveProduct;
use App\Actions\Inventory\ManageStock;
use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\CustomerAddress;
use App\Models\DeliveryMethod;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Models\Product;
use App\Models\ShoppingCart;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StoreOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_purchase_updates_inventory_reports_and_customer_history_after_verified_payment(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-12 02:00:00', 'UTC'));
        [$category, $product] = $this->product();
        $stock = $product->inventoryItems()->sole();
        $admin = User::factory()->administrator()->create();
        $customer = User::factory()->create();
        app(ManageStock::class)->move($stock, InventoryMovementType::Entry, 5, 'Producción', $admin, Str::uuid()->toString());
        $this->actingAs($admin)->post(route('admin.delivery.store'), [
            'type' => 'shipping', 'name' => 'Envío', 'instructions' => 'Entrega acordada', 'price' => '10.00', 'active' => true,
        ])->assertSessionHasNoErrors();

        $this->actingAs($customer)->post(route('shop.cart.store', $product), ['quantity' => 2])->assertSessionHasNoErrors();
        $this->from(route('shop.checkout.show'))->post(route('shop.checkout.address'), $this->address())->assertSessionHasNoErrors();
        $quote = $this->get(route('shop.checkout.show'))->assertInertia(fn (Assert $page) => $page
            ->where('quote.total', 5000)->where('quote.discount', 1000)->where('addresses.0.street', 'Jirón de prueba 25'));
        $data = $quote->inertiaProps();
        $this->post(route('shop.checkout.store'), [
            'token' => $data['quote']['token'], 'signature' => $data['quote']['signature'],
            'delivery_method_id' => $data['deliveryId'], 'address_id' => $data['addresses'][0]['id'],
            'recipient' => 'Cliente', 'phone' => '999 123 456',
        ])->assertSessionHasNoErrors();
        $order = Order::sole();
        $this->assertSame(2, $stock->refresh()->reserved);

        config()->set('services.mercadopago', [
            'sandbox' => true, 'public_key' => 'test-public', 'access_token' => 'test-private',
            'webhook_secret' => 'test-secret', 'seller_id' => '12345',
        ]);
        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            $id = 'ORDTST01KBD0NXX289XWW91Q9NNJ26V3';
            $attempt = PaymentAttempt::sole();

            return $request->method() === 'POST' ? Http::response(['id' => $id], 201) : Http::response([
                'id' => $id, 'external_reference' => $attempt->reference, 'type' => 'online', 'user_id' => '12345',
                'currency' => 'PEN', 'country_code' => 'PER', 'live_mode' => false,
                'status' => 'processed', 'status_detail' => 'accredited', 'total_amount' => '50.00',
                'total_paid_amount' => '50.00', 'transactions' => ['payments' => [[
                    'id' => 'PAY01KBD0NXX289XWW91Q9P1BF71Q', 'status' => 'processed', 'status_detail' => 'accredited',
                    'amount' => '50.00', 'paid_amount' => '50.00',
                ]]],
            ]);
        });
        $this->postJson(route('customer.payments.store', $order), [
            'client_key' => Str::uuid()->toString(), 'payment_token' => str_repeat('a', 32), 'method' => 'visa', 'type' => 'debit_card',
        ])->assertOk()->assertJsonPath('status', 'approved');

        $this->assertSame(3, $stock->refresh()->on_hand);
        $this->assertSame(0, $stock->reserved);
        $this->assertSame(0, ShoppingCart::sole()->items()->count());
        $this->actingAs($admin);
        foreach (['preparing', 'shipped', 'delivered'] as $status) {
            $this->patch(route('admin.orders.status', $order), [
                'status' => $status, 'tracking' => 'PE-123',
            ])->assertSessionHasNoErrors();
        }

        $this->assertSame(OrderStatus::Delivered, $order->refresh()->status);
        $this->assertSame(5, $order->events()->count());
        $this->actingAs($customer)->get(route('customer.orders.show', $order))->assertInertia(fn (Assert $page) => $page
            ->where('order.tracking', 'PE-123')->where('order.status', 'delivered')->where('payments.0.status', 'approved'));
        $this->get(route('admin.reports.download'))->assertForbidden();

        $filters = ['from' => '2026-12-11', 'to' => '2026-12-11', 'category_id' => $category->id, 'product_id' => $product->id, 'status' => 'delivered'];
        $product->update(['category_id' => Category::create(['name' => 'Otra categoría'])->id]);
        $this->actingAs($admin)->get(route('admin.reports.index', $filters))
            ->assertInertia(fn (Assert $page) => $page->where('sales.orders', 1)->where('sales.sales', 0)->where('sales.net', 0));
        $this->get(route('admin.reports.index', $filters + ['environment' => 'sandbox']))
            ->assertInertia(fn (Assert $page) => $page->where('sales.sales', 1)->where('sales.net', 5000)
                ->where('sales.series.0.date', '2026-12-11')->where('sales.top.0.units', 2)->where('rows.data.0.gross', 5000));
        $this->get(route('admin.dashboard', ['from' => $filters['from'], 'to' => $filters['to'], 'environment' => 'sandbox']))
            ->assertInertia(fn (Assert $page) => $page->where('sales.net', 5000)->where('inventory.available', 3)->where('movements', 3));
        $csv = $this->get(route('admin.reports.download', $filters + ['environment' => 'sandbox']))
            ->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->streamedContent();
        $this->assertStringContainsString($order->code.',', $csv);
        $this->assertStringContainsString(',50.00,sandbox,', $csv);
        $this->assertStringNotContainsString($customer->email, $csv);
    }

    public function test_reports_reject_invalid_periods_and_export_cells_as_text(): void
    {
        $admin = User::factory()->administrator()->create();
        $customer = User::factory()->create();
        $method = DeliveryMethod::create(['type' => 'pickup', 'name' => 'Recojo', 'active' => true, 'fee' => 0]);
        Order::create([
            'user_id' => $customer->id, 'checkout_token' => Str::uuid()->toString(), 'code' => '=1+1',
            'status' => 'pending_payment', 'delivery_method_id' => $method->id, 'delivery_type' => 'pickup',
            'delivery_name' => 'Recojo', 'recipient' => 'Cliente', 'email' => $customer->email, 'phone' => '999 111 222',
            'subtotal' => 100, 'discount' => 0, 'shipping' => 0, 'total' => 100, 'expires_at' => now()->addMinutes(30),
        ]);

        $this->actingAs($admin)->getJson(route('admin.reports.index', ['from' => '2025-01-01', 'to' => '2026-12-31']))
            ->assertUnprocessable()->assertJsonValidationErrors('from');
        $csv = $this->get(route('admin.reports.download'))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=1+1", $csv);
    }

    public function test_business_settings_are_admin_only_and_public_changes_and_logo_are_visible(): void
    {
        Storage::fake('local');
        $admin = User::factory()->administrator()->create();
        $customer = User::factory()->create();

        $this->actingAs($customer)->post(route('admin.business.update'), ['name' => 'Cambio'])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.business.update'), ['name' => 'Taller', 'instagram' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('instagram');
        $this->post(route('admin.business.update'), [
            'name' => 'Taller del Valle', 'email' => 'contacto@example.test', 'location' => 'Cusco',
            'logo' => UploadedFile::fake()->createWithContent('logo.png', base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl0mH8AAAAASUVORK5CYII=',
            )), 'privacy_policy' => 'Política de prueba',
        ])->assertSessionHasNoErrors();
        $logo = BusinessSetting::current()->logo_path;
        Storage::disk('local')->assertExists($logo);
        $this->get(route('shop.business.logo'))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('business.name', 'Taller del Valle'));
        $this->get(route('shop.business.about'))->assertInertia(fn (Assert $page) => $page
            ->where('policies.privacy_policy', 'Política de prueba')->where('business.location', 'Cusco'));
        $this->post(route('admin.business.update'), ['name' => 'Taller del Valle', 'remove_logo' => true])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($logo);
        $this->get(route('shop.business.logo'))->assertNotFound();
    }

    public function test_customers_are_scoped_and_addresses_cannot_be_modified_by_another_customer(): void
    {
        $admin = User::factory()->administrator()->create();
        $customer = User::factory()->create(['name' => 'Cliente Valle']);
        $other = User::factory()->create();
        $address = $other->addresses()->create($this->address());

        $this->actingAs($customer)->get(route('admin.customers.index'))->assertForbidden();
        $this->patch(route('customer.addresses.update', $address), $this->address())->assertNotFound();
        $this->delete(route('customer.addresses.destroy', $address))->assertNotFound();
        $this->post(route('customer.addresses.store'), $this->address())->assertSessionHasNoErrors();
        $mine = $customer->addresses()->sole();
        $this->patch(route('customer.addresses.update', $mine), array_replace($this->address(), ['street' => 'Otra calle']))
            ->assertSessionHasNoErrors();
        $this->get(route('customer.addresses.index'))->assertInertia(fn (Assert $page) => $page->has('addresses', 1)->where('addresses.0.street', 'Otra calle'));

        $this->actingAs($admin)->get(route('admin.customers.index', ['q' => 'Cliente Valle']))
            ->assertInertia(fn (Assert $page) => $page->where('customers.total', 1)->missing('customers.data.0.password'));
        $this->get(route('admin.customers.show', $admin))->assertNotFound();
        $this->delete(route('admin.customers.addresses.destroy', [$customer, $address]))->assertNotFound();
        $this->patch(route('admin.customers.update', $customer), ['name' => 'Nuevo nombre', 'role' => 'administrator'])
            ->assertSessionHasNoErrors();
        $this->assertSame(UserRole::Customer, $customer->refresh()->role);
        $this->assertSame('Nuevo nombre', $customer->name);
        $this->delete(route('admin.customers.addresses.destroy', [$customer, $mine]))->assertSessionHasNoErrors();
        $this->assertTrue(CustomerAddress::query()->whereKey($address->id)->exists());
    }

    public function test_favorites_persist_and_related_products_only_include_active_products_in_the_category(): void
    {
        [$category, $product] = $this->product();
        [, $related] = $this->product($category);
        [, $hidden] = $this->product($category, 'draft');
        $user = User::factory()->create();

        $this->get(route('shop.favorites.index'))->assertRedirect(route('login'));
        $this->get(route('shop.products.show', $product))->assertInertia(fn (Assert $page) => $page
            ->has('related', 1)->where('related.0.id', $related->id));
        $this->actingAs($user)->put(route('shop.favorites.store', $hidden))->assertNotFound();
        $this->put(route('shop.favorites.store', $product))->assertRedirect();
        $this->put(route('shop.favorites.store', $product))->assertRedirect();
        $this->get(route('shop.favorites.index'))->assertInertia(fn (Assert $page) => $page->where('products.total', 1));
        $this->assertSame(1, $user->favorites()->count());
        $this->delete(route('shop.favorites.destroy', $product))->assertRedirect();
        $this->assertSame(0, $user->favorites()->count());
    }

    /** @return array{Category, Product} */
    private function product(?Category $category = null, string $status = 'active'): array
    {
        $category ??= Category::create(['name' => 'Cerámica']);
        $product = app(SaveProduct::class)->handle(null, [
            'category_id' => $category->id, 'sku' => Str::upper(Str::random(12)), 'name' => 'Vasija',
            'price' => '25.00', 'promotional_price' => '20.00', 'status' => $status, 'variants' => [],
        ]);

        return [$category, $product];
    }

    /** @return array<string, string> */
    private function address(): array
    {
        return ['street' => 'Jirón de prueba 25', 'district' => 'Cercado', 'region' => 'Lima', 'province' => 'Lima'];
    }
}
