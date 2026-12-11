<?php

namespace Tests\Feature;

use App\Actions\Catalog\SaveProduct;
use App\Actions\Inventory\ManageStock;
use App\Actions\Purchase\ManageCart;
use App\Actions\Purchase\OrderLifecycle;
use App\Actions\Purchase\QuotePurchase;
use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\CustomerAddress;
use App\Models\DeliveryMethod;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShoppingCart;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cart_persists_and_merges_with_the_account_and_variants_can_be_changed(): void
    {
        $product = $this->product(variants: [['color' => 'Azul', 'finish' => 'Mate'], ['color' => 'Azul', 'finish' => 'Brillante']]);
        [$blue, $green] = $product->inventoryItems()->orderBy('id')->get()->all();
        $this->stock($blue, 5);
        $this->stock($green, 7);

        $response = $this->post(route('shop.cart.store', $product), ['variant_id' => $blue->variant_id, 'quantity' => 2]);
        $response->assertSessionHasNoErrors()->assertRedirect(route('shop.cart.index'));
        $cookie = $response->getCookie(ManageCart::COOKIE);
        $this->assertNotNull($cookie);
        $this->withCookie(ManageCart::COOKIE, $cookie->getValue())
            ->get(route('shop.cart.index'))
            ->assertInertia(fn (Assert $page) => $page->component('shop/cart')->where('quote.lines.0.quantity', 2)
                ->where('quote.lines.0.variants.0.label', 'Azul · Mate')->where('quote.lines.0.variants.1.label', 'Azul · Brillante'));
        $this->get(route('shop.checkout.show'))->assertRedirect(route('login'));

        $customer = User::factory()->create();
        $accountCart = $this->cart($customer, $blue, 1);
        $this->actingAs($customer)->get(route('shop.cart.index'))
            ->assertInertia(fn (Assert $page) => $page->where('quote.lines.0.quantity', 3));
        $this->assertDatabaseCount('shopping_carts', 1);

        $line = $accountCart->items()->sole();
        $this->patch(route('shop.cart.update', $line->id), ['variant_id' => $green->variant_id, 'quantity' => 4])->assertSessionHasNoErrors();
        $line = $accountCart->items()->sole();
        $this->assertSame($green->id, $line->inventory_item_id);
        $this->assertSame(4, $line->quantity);
        $this->delete(route('shop.cart.destroy', $line->id))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_orders_use_server_prices_and_reserve_once_even_when_checkout_is_retried(): void
    {
        $customer = User::factory()->create();
        $item = $this->product(variants: [['finish' => 'Pulido']])->inventoryItems()->sole();
        $this->stock($item, 5);
        $cart = $this->cart($customer, $item, 2);
        $method = DeliveryMethod::create(['type' => 'shipping', 'name' => 'Envío', 'fee' => 650, 'active' => true]);

        $this->actingAs($customer)->from(route('shop.checkout.show'))->post(route('shop.checkout.address'), [
            'street' => 'Calle de prueba 123', 'district' => 'Cercado', 'province' => 'Lima', 'region' => 'Lima',
        ])->assertSessionHasNoErrors()->assertRedirect(route('shop.checkout.show'));
        $address = CustomerAddress::query()->where('user_id', $customer->id)->sole();
        $this->get(route('shop.checkout.show'))->assertInertia(fn (Assert $page) => $page->component('shop/checkout')
            ->where('quote.total', 5750)->where('addresses.0.id', $address->id));

        $data = $this->checkout($cart, $method) + ['address_id' => $address->id, 'total' => 1, 'price' => 1];
        $this->post(route('shop.checkout.store'), $data)->assertSessionHasNoErrors();
        $order = Order::sole();
        $this->post(route('shop.checkout.store'), $data)->assertRedirect(route('customer.orders.show', $order));
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(6400, $order->subtotal);
        $this->assertSame(1300, $order->discount);
        $this->assertSame(650, $order->shipping);
        $this->assertSame(5750, $order->total);
        $this->assertSame($address->street, $order->address['street']);
        $this->assertSame(2550, $order->lines()->sole()->unit_price);
        $this->assertSame('Pulido', $order->lines()->sole()->variant);
        $this->assertSame(5, $item->refresh()->on_hand);
        $this->assertSame(2, $item->reserved);
        $this->assertDatabaseCount('inventory_reservations', 1);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_checkout_rejects_a_stale_price_and_a_second_prereservation_quote_cannot_oversell(): void
    {
        $product = $this->product();
        $item = $product->inventoryItems()->sole();
        $this->stock($item, 2);
        $first = User::factory()->create();
        $second = User::factory()->create();
        $firstCart = $this->cart($first, $item, 2);
        $secondCart = $this->cart($second, $item, 2);
        $method = $this->pickup();
        $stale = $this->checkout($firstCart, $method);
        $product->update(['promotional_price' => '26.00']);

        $this->actingAs($first)->post(route('shop.checkout.store'), $stale)->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
        $secondQuote = $this->checkout($secondCart, $method);
        $this->post(route('shop.checkout.store'), $this->checkout($firstCart, $method))->assertSessionHasNoErrors();
        $this->actingAs($second)->post(route('shop.checkout.store'), $secondQuote)->assertSessionHasErrors('cart');

        $this->assertSame(0, $item->refresh()->available());
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('inventory_reservations', 1);
    }

    public function test_expired_and_cancelled_orders_release_the_reserved_stock_and_protect_customer_history(): void
    {
        $this->freezeTime();
        $customer = User::factory()->create();
        $item = $this->product()->inventoryItems()->sole();
        $this->stock($item, 8);
        $method = $this->pickup();
        $cart = $this->cart($customer, $item, 4);
        $this->actingAs($customer)->post(route('shop.checkout.store'), $this->checkout($cart, $method))->assertSessionHasNoErrors();
        $expiring = Order::sole();
        $this->assertSame(now()->addMinutes(30)->format('Y-m-d H:i:s'), $expiring->expires_at->utc()->format('Y-m-d H:i:s'));
        $this->travel(31)->minutes();
        $this->artisan('orders:expire')->assertExitCode(0);
        $this->artisan('orders:expire')->assertExitCode(0);
        $this->assertSame(OrderStatus::Expired, $expiring->refresh()->status);
        $this->assertSame(8, $item->refresh()->available());

        $cart->items()->create(['inventory_item_id' => $item->id, 'quantity' => 3]);
        $this->post(route('shop.checkout.store'), $this->checkout($cart->refresh(), $method))->assertSessionHasNoErrors();
        $cancellable = Order::query()->latest('id')->firstOrFail();
        $other = User::factory()->create();
        $this->actingAs($other)->get(route('customer.orders.show', $cancellable))->assertNotFound();
        $this->patch(route('customer.orders.cancel', $cancellable))->assertNotFound();
        $this->actingAs($customer)->patch(route('customer.orders.cancel', $cancellable))->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Cancelled, $cancellable->refresh()->status);
        $this->assertSame(8, $item->refresh()->available());
        $this->get(route('customer.orders.index'))->assertInertia(fn (Assert $page) => $page
            ->component('orders/index')->where('orders.total', 2)
            ->missing('orders.data.0.email')->missing('orders.data.0.phone')->missing('orders.data.0.address'));
    }

    public function test_checkout_expires_only_orders_with_stock_used_by_the_cart(): void
    {
        $this->freezeTime();
        $first = User::factory()->create();
        $second = User::factory()->create();
        $buyer = User::factory()->create();
        $item = $this->product()->inventoryItems()->sole();
        $unrelated = $this->product(sku: 'CER-02')->inventoryItems()->sole();
        $this->stock($item, 2);
        $this->stock($unrelated, 2);
        $method = $this->pickup();
        $this->actingAs($first)->post(route('shop.checkout.store'), $this->checkout($this->cart($first, $item, 2), $method))
            ->assertSessionHasNoErrors();
        $this->actingAs($second)->post(route('shop.checkout.store'), $this->checkout($this->cart($second, $unrelated, 2), $method))
            ->assertSessionHasNoErrors();
        $this->cart($buyer, $item, 2);
        $this->travel(31)->minutes();

        $this->actingAs($buyer)->get(route('shop.checkout.show'))->assertInertia(fn (Assert $page) => $page
            ->where('quote.ready', true)->where('quote.lines.0.available', 2));
        $this->assertSame(OrderStatus::Expired, $first->orders()->sole()->status);
        $this->assertSame(OrderStatus::Pending, $second->orders()->sole()->status);
        $this->assertSame(2, $unrelated->refresh()->reserved);
    }

    public function test_administrators_can_progress_a_pickup_after_payment_confirmation(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->administrator()->create();
        $item = $this->product()->inventoryItems()->sole();
        $this->stock($item, 6);
        $cart = $this->cart($customer, $item, 2);
        $this->actingAs($customer)->post(route('shop.checkout.store'), $this->checkout($cart, $this->pickup()))->assertSessionHasNoErrors();
        $order = Order::sole();

        $this->patch(route('admin.orders.status', $order), ['status' => 'confirmed'])->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['status' => 'delivered'])->assertSessionHasErrors('status');
        $this->patch(route('admin.orders.status', $order), ['status' => 'confirmed'])->assertSessionHasErrors('status');
        DB::transaction(fn () => app(OrderLifecycle::class)->confirmPaid(Order::query()->lockForUpdate()->findOrFail($order->id)));
        foreach (['preparing', 'ready_for_pickup', 'delivered'] as $status) {
            $this->patch(route('admin.orders.status', $order), ['status' => $status])->assertSessionHasNoErrors();
        }

        $this->assertSame(OrderStatus::Delivered, $order->refresh()->status);
        $this->assertSame(4, $item->refresh()->on_hand);
        $this->assertSame(0, $item->reserved);
        $this->assertSame(5, $order->events()->count());
        $this->assertDatabaseHas('inventory_movements', ['type' => 'exit', 'quantity_delta' => -2, 'reserved_delta' => -2]);
    }

    public function test_shipping_requires_an_owned_address_and_inactive_delivery_methods_are_rejected(): void
    {
        $customer = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->administrator()->create();
        $item = $this->product()->inventoryItems()->sole();
        $this->stock($item, 3);
        $cart = $this->cart($customer, $item, 1);
        $delivery = ['type' => 'shipping', 'name' => 'Envío', 'price' => '9.50', 'active' => true];
        $this->actingAs($customer)->post(route('admin.delivery.store'), $delivery)->assertForbidden();
        $this->actingAs($admin)->post(route('admin.delivery.store'), $delivery)
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.delivery.index'));
        $method = DeliveryMethod::sole();
        $this->assertSame(950, $method->fee);
        $address = CustomerAddress::create(['user_id' => $other->id, 'street' => 'Calle 1', 'district' => 'A', 'province' => 'B', 'region' => 'C']);
        $data = $this->checkout($cart, $method) + ['address_id' => $address->id];

        $this->actingAs($customer)->post(route('shop.checkout.store'), $data)->assertSessionHasErrors('address_id');
        $this->actingAs($admin)->patch(route('admin.delivery.update', $method), array_replace($delivery, ['active' => false]))
            ->assertSessionHasNoErrors();
        $this->actingAs($customer)->post(route('shop.checkout.store'), $data)->assertSessionHasErrors('delivery_method_id');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(3, $item->refresh()->available());
    }

    /** @param list<array<string, string>> $variants */
    private function product(array $variants = [], string $sku = 'CER-01'): Product
    {
        return app(SaveProduct::class)->handle(null, [
            'category_id' => Category::firstOrCreate(['name' => 'Cerámica'])->id,
            'sku' => $sku, 'name' => 'Vasija', 'price' => '32.00', 'promotional_price' => '25.50',
            'status' => 'active', 'variants' => $variants,
        ]);
    }

    private function stock(InventoryItem $item, int $quantity): void
    {
        app(ManageStock::class)->move($item, InventoryMovementType::Entry, $quantity, 'Prueba', User::factory()->administrator()->create(), Str::uuid()->toString());
    }

    private function cart(User $user, InventoryItem $item, int $quantity): ShoppingCart
    {
        $cart = ShoppingCart::create(['user_id' => $user->id, 'checkout_token' => Str::uuid()->toString()]);
        $cart->items()->create(['inventory_item_id' => $item->id, 'quantity' => $quantity]);

        return $cart;
    }

    private function pickup(): DeliveryMethod
    {
        return DeliveryMethod::create(['type' => 'pickup', 'name' => 'Recojo', 'fee' => 0, 'active' => true]);
    }

    /** @return array<string, mixed> */
    private function checkout(ShoppingCart $cart, DeliveryMethod $method): array
    {
        $quote = app(QuotePurchase::class)->make($cart, $method);

        return ['recipient' => 'Cliente de prueba', 'phone' => '999 555 444',
            'delivery_method_id' => $method->id, 'token' => $quote['token'], 'signature' => $quote['signature']];
    }
}
