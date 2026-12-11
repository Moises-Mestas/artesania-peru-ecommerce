<?php

namespace Tests\Feature;

use App\Actions\Purchase\OrderLifecycle;
use App\Enums\OrderStatus;
use App\Jobs\SendOrderStatusEmail;
use App\Models\DeliveryMethod;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderStatusEmail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class IntegrationReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_email_templates_keep_the_signed_and_tokenized_links(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'registro@example.test']);
        $verification = (new VerifyEmail)->toMail($user);
        $this->assertTrue(URL::hasValidSignature(Request::create($verification->actionUrl)));
        $this->assertStringContainsString('Confirma tu correo electrónico', $verification->render()->toHtml());

        $token = Str::random(32);
        $reset = (new ResetPassword($token))->toMail($user);
        $this->assertSame(route('password.reset', ['token' => $token, 'email' => $user->email]), $reset->actionUrl);
        $this->assertStringContainsString('Restablece tu contraseña', $reset->render()->toHtml());
    }

    public function test_order_confirmation_and_followup_queue_once_and_use_the_verified_account(): void
    {
        Queue::fake([SendOrderStatusEmail::class]);
        Notification::fake();
        $customer = User::factory()->create(['email' => 'pedido@example.test']);
        $method = DeliveryMethod::create(['type' => 'pickup', 'name' => 'Recojo', 'fee' => 0, 'active' => true]);
        $order = Order::create([
            'user_id' => $customer->id, 'checkout_token' => (string) Str::uuid(), 'code' => 'ART-MAIL-001',
            'status' => OrderStatus::Pending, 'delivery_method_id' => $method->id,
            'delivery_type' => 'pickup', 'delivery_name' => 'Recojo', 'recipient' => 'Cliente',
            'email' => 'correo-anterior@example.test', 'phone' => '999111222', 'subtotal' => 2500,
            'discount' => 0, 'shipping' => 0, 'total' => 2500, 'expires_at' => now()->addMinutes(30),
        ]);
        $lifecycle = app(OrderLifecycle::class);
        DB::transaction(function () use ($order, $lifecycle): void {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $this->assertTrue($lifecycle->confirmPaid($locked));
            $this->assertFalse($lifecycle->confirmPaid($locked));
        });
        $lifecycle->transition($order, OrderStatus::Preparing, User::factory()->administrator()->create());
        Queue::assertPushed(SendOrderStatusEmail::class, 2);
        foreach ($order->events()->get() as $event) {
            Queue::assertPushed(SendOrderStatusEmail::class, fn (SendOrderStatusEmail $job): bool => $job->eventId === $event->id
                && $job->queue === 'mail' && $job->afterCommit === true);
            (new SendOrderStatusEmail($event->id))->handle();
        }

        $messages = Notification::sent($customer, OrderStatusEmail::class);
        $this->assertCount(2, $messages);
        $confirmation = $messages[0]->toMail($customer);
        $this->assertSame('Compra confirmada · ART-MAIL-001', $confirmation->subject);
        $this->assertSame(route('customer.orders.show', $order), $confirmation->actionUrl);
        $this->assertStringContainsString('S/ 25.00', $confirmation->render()->toHtml());
        $this->assertSame('Pedido en preparación · ART-MAIL-001', $messages[1]->toMail($customer)->subject);

        Notification::fake();
        $customer->forceFill(['email_verified_at' => null])->save();
        (new SendOrderStatusEmail($order->events()->firstOrFail()->id))->handle();
        Notification::assertNothingSent();
    }

    public function test_mercado_pago_preflight_uses_only_the_read_only_methods_endpoint(): void
    {
        config()->set('services.mercadopago', [
            'sandbox' => true, 'public_key' => 'test-public', 'access_token' => 'test-private',
            'seller_id' => '12345', 'webhook_secret' => 'test-signing-secret', 'yape' => false,
        ]);
        Http::preventStrayRequests();
        Http::fake(['https://api.mercadopago.com/v1/payment_methods' => Http::response([
            ['id' => 'visa', 'payment_type_id' => 'credit_card', 'status' => 'active'],
            ['id' => 'yape', 'payment_type_id' => 'bank_transfer', 'status' => 'active'],
        ])]);
        $this->artisan('integraciones:comprobar-mercadopago')
            ->expectsOutput('Tarjetas activas en la respuesta sí')
            ->expectsOutput('Yape activo en la respuesta sí')
            ->expectsOutput('Yape habilitado en la tienda no')
            ->assertExitCode(0);
        Http::assertSentCount(1);
        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'GET'
            && $request->url() === 'https://api.mercadopago.com/v1/payment_methods');
    }

    public function test_smtp_probe_requires_an_explicit_smtp_transport(): void
    {
        config()->set('mail.default', 'log');
        $this->artisan('integraciones:probar-smtp', ['destinatario' => 'buzon@example.test'])->assertExitCode(1);
    }
}
