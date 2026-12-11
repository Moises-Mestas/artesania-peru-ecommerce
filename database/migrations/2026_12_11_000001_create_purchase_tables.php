<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_reservations', fn (Blueprint $table) => $table->timestampTz('consumed_at')->nullable());

        Schema::create('shopping_carts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->uuid('guest_token')->nullable()->unique();
            $table->uuid('checkout_token')->unique();
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shopping_cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->unique(['shopping_cart_id', 'inventory_item_id']);
        });

        Schema::create('customer_addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('street', 180);
            $table->string('district', 80);
            $table->string('province', 80);
            $table->string('region', 80);
            $table->string('reference', 180)->nullable();
            $table->timestamps();
        });

        Schema::create('delivery_methods', function (Blueprint $table): void {
            $table->id();
            $table->enum('type', ['shipping', 'pickup']);
            $table->string('name', 100);
            $table->string('instructions', 500)->nullable();
            $table->unsignedBigInteger('fee');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('checkout_token')->unique();
            $table->string('code', 44)->unique();
            $table->enum('status', ['pending_payment', 'confirmed', 'preparing', 'shipped', 'ready_for_pickup', 'delivered', 'cancelled', 'expired']);
            $table->foreignId('delivery_method_id')->constrained()->restrictOnDelete();
            $table->string('delivery_type', 16);
            $table->string('delivery_name', 100);
            $table->string('delivery_instructions', 500)->nullable();
            $table->string('recipient', 120);
            $table->string('email');
            $table->string('phone', 32);
            $table->json('address')->nullable();
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('discount');
            $table->unsignedBigInteger('shipping');
            $table->unsignedBigInteger('total');
            $table->timestampTz('expires_at');
            $table->string('tracking', 120)->nullable();
            $table->timestamps();
            $table->index(['status', 'expires_at']);
            $table->index(['user_id', 'id']);
        });

        Schema::create('order_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('inventory_reservation_id')->unique()->constrained()->restrictOnDelete();
            $table->string('name', 160);
            $table->string('sku', 64);
            $table->string('variant', 255)->nullable();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('normal_price');
            $table->unsignedBigInteger('unit_price');
        });

        Schema::create('order_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('status', 24);
            $table->timestampTz('created_at');
        });
    }

    public function down(): void
    {
        foreach (['order_events', 'order_lines', 'orders', 'delivery_methods', 'customer_addresses', 'cart_items', 'shopping_carts'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('inventory_reservations', fn (Blueprint $table) => $table->dropColumn('consumed_at'));
    }
};
