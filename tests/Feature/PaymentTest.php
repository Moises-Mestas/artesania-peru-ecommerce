<?php

namespace Tests\Feature;

use App\Actions\Catalog\SaveProduct;
use App\Actions\Inventory\ManageStock;
use App\Actions\Payments\ManagePayments;
use App\Actions\Purchase\PlaceOrder;
use App\Actions\Purchase\QuotePurchase;
use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Category;
use App\Models\DeliveryMethod;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Models\ShoppingCart;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'https://api.mercadopago.com/v1/orders';

    private const ORDER_ID = 'ORDTST01KBD0NXX289XWW91Q9NNJ26V3';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config()->set('services.mercadopago', [
            'sandbox' => true, 'access_token' => 'test-access-stub', 'public_key' => 'test-public-stub',
            'seller_id' => '12345', 'webhook_secret' => 'test-signing-secret', 'yape' => true,
        ]);
    }

    public function test_only_backend_verified_approval_confirms_and_consumes_stock_once(): void
    {
        [$customer, $order, $stock] = $this->order();
        $data = $this->card();
        $admin = User::factory()->administrator()->create();

        $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['status' => 'confirmed'])
            ->assertSessionHasErrors('status');
        $this->assertSame(2, $stock->refresh()->reserved);

        Http::fake(function (Request $request) use ($data, $order) {
            $attempt = PaymentAttempt::sole();
            if ($request->method() === 'POST') {
                $this->assertTrue($request->hasHeader('X-Idempotency-Key', $attempt->reference));
                $this->assertTrue($request->hasHeader('Authorization', 'Bearer test-access-stub'));
                $this->assertSame('64.00', $request['total_amount']);
                $this->assertSame($attempt->reference, $request['external_reference']);
                $this->assertSame(1, $request['transactions']['payments'][0]['payment_method']['installments']);
                $repeat = app(ManagePayments::class)->submit($order, array_replace($data, ['client_key' => Str::uuid()->toString()]));
                $this->assertSame($attempt->id, $repeat['attempt']->id);

                return Http::response(['id' => self::ORDER_ID, 'status' => 'processed'], 201);
            }

            return Http::response($this->remote($attempt));
        });

        $this->actingAs($customer)->get(route('customer.payments.show', $order))
            ->assertInertia(fn (Assert $page) => $page->component('shop/pay')->where('publicKey', 'test-public-stub')
                ->missing('access_token')->missing('webhook_secret'));
        $this->postJson(route('customer.payments.store', $order), $data + ['amount' => '0.01', 'currency' => 'USD'])
            ->assertOk()->assertJsonPath('status', 'approved');
        $this->postJson(route('customer.payments.store', $order), $data)->assertOk()->assertJsonPath('status', 'approved');
        $this->postJson(route('customer.payments.store', $order), $this->card())->assertOk();
        Http::assertSentCount(2);

        $this->assertSame(OrderStatus::Confirmed, $order->refresh()->status);
        $this->assertSame(PaymentStatus::Approved, PaymentAttempt::sole()->status);
        $this->assertSame(3, $stock->refresh()->on_hand);
        $this->assertSame(0, $stock->reserved);
        $this->assertDatabaseCount('payment_attempts', 1);
        $this->assertDatabaseHas('inventory_movements', ['type' => 'exit', 'quantity_delta' => -2, 'reserved_delta' => -2]);
        $this->postWebhook()->assertOk();
        $this->assertSame(2, $order->events()->count());

        $this->actingAs($admin)->get(route('admin.orders.show', $order))
            ->assertInertia(fn (Assert $page) => $page->where('payments.0.status', 'approved')->where('nextStatuses.0', 'preparing')
                ->missing('payments.0.client_key')->missing('payments.0.refund_key'));
    }

    public function test_webhook_rejects_bad_or_old_signatures_and_ignores_the_body_status(): void
    {
        [$customer, $order, $stock] = $this->order();
        $status = 'processing';
        Http::fake(function (Request $request) use (&$status) {
            if ($request->method() === 'POST') {
                return Http::response(['id' => self::ORDER_ID, 'status' => 'processed'], 201);
            }

            return Http::response($this->remote(PaymentAttempt::sole(), $status, $status === 'processed' ? 'accredited' : 'in_process'));
        });

        $this->actingAs($customer)->postJson(route('customer.payments.store', $order), $this->card())
            ->assertOk()->assertJsonPath('status', 'pending');
        $this->postWebhook(valid: false)->assertUnauthorized();
        $this->postWebhook(timestamp: now()->subMinutes(8)->timestamp)->assertUnauthorized();
        $this->postWebhook(live: true)->assertBadRequest();
        Http::assertSentCount(2);

        $this->postWebhook(timestamp: now()->timestamp * 1000)->assertOk();
        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
        $this->assertSame(5, $stock->refresh()->on_hand);

        $status = 'processed';
        $this->postWebhook()->assertOk();
        $this->assertSame(OrderStatus::Confirmed, $order->refresh()->status);
        $this->assertSame(3, $stock->refresh()->on_hand);
    }

    public function test_late_approval_is_refunded_after_expiration_without_inventory_exit(): void
    {
        $this->freezeTime();
        [$customer, $order, $stock] = $this->order();
        $status = 'processing';
        $refunds = 0;
        Http::fake(function (Request $request) use (&$status, &$refunds) {
            if ($request->url() === self::API.'/'.self::ORDER_ID.'/refund') {
                $this->assertTrue($request->hasHeader('X-Idempotency-Key', PaymentAttempt::sole()->refund_key));
                $refunds++;
                $status = 'refunded';

                return Http::response([], 201);
            }
            if ($request->method() === 'POST') {
                return Http::response(['id' => self::ORDER_ID], 201);
            }

            return Http::response($this->remote(PaymentAttempt::sole(), $status, match ($status) {
                'processing' => 'in_process',
                'refunded' => 'refunded',
                default => 'accredited',
            }));
        });

        $this->actingAs($customer)->postJson(route('customer.payments.store', $order), $this->card())->assertOk();
        $this->travel(31)->minutes();
        $this->artisan('orders:expire')->assertExitCode(0);
        $status = 'processed';
        $this->postWebhook()->assertOk();
        $this->assertSame(PaymentStatus::RefundPending, PaymentAttempt::sole()->status);
        $this->artisan('payments:reconcile')->assertExitCode(0);
        $this->artisan('payments:reconcile')->assertExitCode(0);

        $this->assertSame(OrderStatus::Expired, $order->refresh()->status);
        $this->assertSame(PaymentStatus::Refunded, PaymentAttempt::sole()->status);
        $this->assertSame(6400, PaymentAttempt::sole()->refunded_amount);
        $this->assertSame(5, $stock->refresh()->on_hand);
        $this->assertSame(0, $stock->reserved);
        $this->assertSame(1, $refunds);
    }

    public function test_rejection_allows_a_new_yape_attempt_and_a_replay_does_not_create_another_charge(): void
    {
        [$customer, $order, $stock] = $this->order();
        $newOrderId = 'ORDTST01KBD0NXX289XWW91Q9NNJ26V4';
        Http::fake(function (Request $request) use ($newOrderId) {
            $attempt = PaymentAttempt::query()->latest('id')->firstOrFail();
            $isYape = $attempt->method === 'yape';
            if ($request->method() === 'POST') {
                if ($isYape) {
                    $this->assertSame('111111111', $request['payer']['phone']['number']);
                    $this->assertSame('yape', $request['transactions']['payments'][0]['payment_method']['id']);
                    $this->assertArrayNotHasKey('otp', $request->data());
                }

                return Http::response(['id' => $isYape ? $newOrderId : self::ORDER_ID], 201);
            }

            return Http::response($isYape
                ? $this->remote($attempt, id: $newOrderId)
                : $this->remote($attempt, 'failed', 'insufficient_amount'));
        });

        $data = $this->card();
        $this->actingAs($customer)->postJson(route('customer.payments.store', $order), $data)
            ->assertOk()->assertJsonPath('status', 'rejected');
        $this->postJson(route('customer.payments.store', $order), $data)->assertOk()->assertJsonPath('status', 'rejected');
        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
        $this->assertSame(2, $stock->refresh()->reserved);

        $this->postJson(route('customer.payments.store', $order), array_replace($this->card(), [
            'method' => 'yape', 'type' => 'debit_card', 'yape_phone' => '111111111',
        ]))->assertOk()->assertJsonPath('status', 'approved');
        $this->assertSame(OrderStatus::Confirmed, $order->refresh()->status);
        $this->assertDatabaseCount('payment_attempts', 2);
        Http::assertSentCount(4);
    }

    public function test_ambiguous_creation_is_recovered_by_reference_and_a_refund_blocks_delivery(): void
    {
        [$customer, $order, $stock] = $this->order();
        $admin = User::factory()->administrator()->create();
        $refunded = false;
        Http::fake(function (Request $request) use (&$refunded) {
            $attempt = PaymentAttempt::sole();
            if ($request->url() === self::API && $request->method() === 'POST') {
                return Http::response([], 503);
            }
            if (str_contains($request->url(), '/search?')) {
                $this->assertSame($attempt->reference, $request['external_reference']);

                return Http::response(['data' => [['id' => self::ORDER_ID, 'external_reference' => $attempt->reference]]]);
            }
            if (str_ends_with($request->url(), '/refund')) {
                $refunded = true;

                return Http::response([], 201);
            }

            return Http::response($this->remote($attempt, $refunded ? 'refunded' : 'processed', $refunded ? 'refunded' : 'accredited'));
        });

        $this->actingAs($customer)->postJson(route('customer.payments.store', $order), $this->card())
            ->assertOk()->assertJsonPath('status', 'submitting');
        $this->postJson(route('customer.payments.store', $order), $this->card())->assertOk();
        Http::assertSentCount(1);
        $this->artisan('payments:reconcile')->assertExitCode(0);
        $this->assertSame(OrderStatus::Confirmed, $order->refresh()->status);

        $this->post(route('admin.orders.refund', $order))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.orders.refund', $order))->assertSessionHasNoErrors();
        $refundKey = PaymentAttempt::sole()->refund_key;
        $this->post(route('admin.orders.refund', $order))->assertSessionHasNoErrors();
        $this->assertSame($refundKey, PaymentAttempt::sole()->refund_key);
        $this->patch(route('admin.orders.status', $order), ['status' => 'preparing'])->assertSessionHasErrors('status');

        $this->travel(2)->minutes();
        $this->artisan('payments:reconcile')->assertExitCode(0);
        $this->assertSame(PaymentStatus::Refunded, PaymentAttempt::sole()->status);
        $this->assertSame(3, $stock->refresh()->on_hand);
        $this->assertSame(0, $stock->reserved);
    }

    public function test_mismatched_totals_and_non_sandbox_results_do_not_apply_to_inventory(): void
    {
        [$customer, $order, $stock] = $this->order();
        $extra = ['total_amount' => '0.01'];
        Http::fake(function (Request $request) use (&$extra) {
            return $request->method() === 'POST' ? Http::response(['id' => self::ORDER_ID], 201)
                : Http::response(array_replace($this->remote(PaymentAttempt::sole()), $extra));
        });

        $this->actingAs($customer)->postJson(route('customer.payments.store', $order), $this->card())
            ->assertOk()->assertJsonPath('status', 'submitting');
        $this->postWebhook()->assertUnprocessable();
        $extra = ['live_mode' => true];
        $this->postWebhook()->assertUnprocessable();
        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
        $this->assertSame(5, $stock->refresh()->on_hand);
        $this->assertSame(2, $stock->reserved);
    }

    public function test_cardholder_challenge_leaves_stock_reserved_until_the_provider_expires_payment(): void
    {
        [$customer, $order, $stock] = $this->order();
        $challenge = 'https://www.mercadopago.com.pe/auth/card/validation/pages/remedies/example?display_mode=self_hosted';
        $expired = false;
        Http::fake(function (Request $request) use (&$expired, $challenge) {
            if ($request->method() === 'POST') {
                $this->assertSame('on_fraud_risk', $request['config']['online']['transaction_security']['validation']);

                return Http::response(['id' => self::ORDER_ID], 201);
            }

            $remote = $this->remote(PaymentAttempt::sole(), $expired ? 'canceled' : 'action_required', $expired ? 'expired' : 'pending_challenge');
            $remote['transactions']['payments'][0]['payment_method']['transaction_security']['url'] = $challenge;

            return Http::response($remote);
        });

        $this->actingAs($customer)->postJson(route('customer.payments.store', $order), $this->card())
            ->assertOk()->assertJsonPath('status', 'pending')->assertJsonPath('challenge', $challenge);
        $this->assertSame(5, $stock->refresh()->on_hand);
        $this->assertSame(2, $stock->reserved);
        $expired = true;
        $this->postWebhook()->assertOk();
        $this->assertSame(PaymentStatus::Expired, PaymentAttempt::sole()->status);
        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
        $this->get(route('customer.orders.show', $order))->assertInertia(fn (Assert $page) => $page->where('canPay', true));
    }

    public function test_checkout_ownership_and_sandbox_switch_are_enforced(): void
    {
        [$customer, $order] = $this->order();
        $other = User::factory()->create();
        Http::fake();

        $this->actingAs($other)->get(route('customer.payments.show', $order))->assertNotFound();
        $this->postJson(route('customer.payments.store', $order), $this->card())->assertNotFound();
        config()->set('services.mercadopago.sandbox', false);
        $this->actingAs($customer)->get(route('customer.payments.show', $order))
            ->assertInertia(fn (Assert $page) => $page->where('publicKey', null));
        $this->post(route('customer.payments.simulate', $order), ['outcome' => 'approve', 'client_key' => Str::uuid()->toString()])->assertNotFound();
        $this->get(route('demo.credits'))->assertNotFound();
        $this->postJson(route('customer.payments.store', $order), $this->card())->assertServiceUnavailable();
        $this->assertDatabaseCount('payment_attempts', 0);
        Http::assertNothingSent();
    }

    public function test_yape_can_be_disabled_without_creating_a_payment_attempt(): void
    {
        [$customer, $order] = $this->order();
        config()->set('services.mercadopago.yape', false);
        Http::fake();

        $this->actingAs($customer)->get(route('customer.payments.show', $order))
            ->assertInertia(fn (Assert $page) => $page->where('yapeEnabled', false)->where('publicKey', 'test-public-stub'));
        $this->postJson(route('customer.payments.store', $order), array_replace($this->card(), [
            'method' => 'yape', 'type' => 'debit_card', 'yape_phone' => '111111111',
        ]))->assertUnprocessable()->assertJsonValidationErrors('method');
        $this->assertDatabaseCount('payment_attempts', 0);
        Http::assertNothingSent();
    }

    public function test_sandbox_reconciliation_leaves_production_payment_records_untouched(): void
    {
        [, $order] = $this->order();
        $attempt = $order->payments()->make([
            'reference' => (string) Str::uuid(), 'client_key' => (string) Str::uuid(),
            'status' => PaymentStatus::Pending, 'method' => 'card',
            'currency' => 'PEN', 'amount' => $order->total,
        ]);
        $attempt->environment = 'production';
        $attempt->save();

        Http::preventStrayRequests();
        $this->artisan('payments:reconcile')->assertExitCode(0);
        $this->assertNull($attempt->refresh()->last_checked_at);
        $this->assertSame(PaymentStatus::Pending, $attempt->status);
    }

    /** @return array{User, Order, InventoryItem} */
    private function order(): array
    {
        $customer = User::factory()->create();
        $product = app(SaveProduct::class)->handle(null, [
            'category_id' => Category::create(['name' => 'Cerámica'])->id,
            'sku' => 'CER-001', 'name' => 'Vasija', 'price' => '32.00', 'status' => 'active', 'variants' => [],
        ]);
        $stock = $product->inventoryItems()->sole();
        app(ManageStock::class)->move($stock, InventoryMovementType::Entry, 5, 'Prueba', $customer, Str::uuid()->toString());
        $method = DeliveryMethod::create(['type' => 'pickup', 'name' => 'Recojo', 'fee' => 0, 'active' => true]);
        $cart = ShoppingCart::create(['user_id' => $customer->id, 'checkout_token' => Str::uuid()->toString()]);
        $cart->items()->create(['inventory_item_id' => $stock->id, 'quantity' => 2]);
        $quote = app(QuotePurchase::class)->make($cart, $method);
        $order = app(PlaceOrder::class)->handle($customer, $cart, [
            'recipient' => 'Cliente', 'phone' => '999 888 777', 'delivery_method_id' => $method->id,
            'token' => $quote['token'], 'signature' => $quote['signature'],
        ]);

        return [$customer, $order, $stock];
    }

    /** @return array<string, string> */
    private function card(): array
    {
        return ['payment_token' => str_repeat('a', 32),
            'client_key' => Str::uuid()->toString(), 'method' => 'visa', 'type' => 'credit_card'];
    }

    /** @return array<string, mixed> */
    private function remote(PaymentAttempt $attempt, string $status = 'processed', string $detail = 'accredited', string $id = self::ORDER_ID): array
    {
        $paymentId = $id === self::ORDER_ID ? 'PAY01KBD0NXX289XWW91Q9P1BF71Q' : 'PAY01KBD0NXX289XWW91Q9P1BF71R';

        return [
            'id' => $id, 'external_reference' => $attempt->reference, 'country_code' => 'PER', 'currency' => 'PEN',
            'user_id' => '12345', 'type' => 'online', 'live_mode' => false, 'total_amount' => '64.00',
            'total_paid_amount' => $status === 'processed' ? '64.00' : '0.00', 'status' => $status, 'status_detail' => $detail,
            'transactions' => ['payments' => [[
                'id' => $paymentId, 'amount' => '64.00', 'paid_amount' => $status === 'processed' ? '64.00' : '0.00',
                'status' => $status, 'status_detail' => $detail,
            ]]],
        ];
    }

    private function postWebhook(bool $valid = true, ?int $timestamp = null, bool $live = false): TestResponse
    {
        $timestamp ??= now()->timestamp;
        $digest = hash_hmac('sha256', 'id:'.strtolower(self::ORDER_ID).';request-id:provider-request-1;ts:'.$timestamp.';',
            $valid ? 'test-signing-secret' : 'another-key');

        return $this->postJson(route('webhooks.mercadopago').'?data.id='.self::ORDER_ID.'&type=order', [
            'type' => 'order', 'live_mode' => $live, 'data' => ['id' => self::ORDER_ID, 'status' => 'processed'],
        ], ['x-signature' => 'ts='.$timestamp.',v1='.$digest, 'x-request-id' => 'provider-request-1']);
    }
}
