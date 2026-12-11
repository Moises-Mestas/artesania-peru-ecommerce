<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('logo_path')->nullable();
            $table->string('email', 150)->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('location', 220)->nullable();
            $table->text('about')->nullable();
            $table->string('instagram', 500)->nullable();
            $table->string('facebook', 500)->nullable();
            $table->string('tiktok', 500)->nullable();
            $table->text('purchase_policy')->nullable();
            $table->text('returns_policy')->nullable();
            $table->text('privacy_policy')->nullable();
            $table->timestamps();
        });
        DB::table('business_settings')->insert(['id' => 1, 'name' => 'Artesanía Perú', 'created_at' => now(), 'updated_at' => now()]);

        Schema::create('favorites', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'product_id']);
        });

        Schema::table('orders', fn (Blueprint $table) => $table->index(['created_at', 'id']));
        Schema::table('payment_attempts', function (Blueprint $table): void {
            $table->string('environment', 12)->default('sandbox');
            $table->index(['environment', 'applied_at']);
        });
        Schema::table('order_lines', function (Blueprint $table): void {
            $table->unsignedBigInteger('product_id')->nullable()->index();
            $table->unsignedBigInteger('category_id')->nullable()->index();
            $table->string('category_name', 160)->nullable();
        });

        DB::statement('UPDATE order_lines
            SET product_id = products.id, category_id = products.category_id, category_name = categories.name
            FROM inventory_reservations
            JOIN inventory_items ON inventory_items.id = inventory_reservations.inventory_item_id
            JOIN products ON products.id = inventory_items.product_id
            JOIN categories ON categories.id = products.category_id
            WHERE inventory_reservations.id = order_lines.inventory_reservation_id');
    }

    public function down(): void
    {
        Schema::table('order_lines', function (Blueprint $table): void {
            $table->dropIndex(['product_id']);
            $table->dropIndex(['category_id']);
            $table->dropColumn(['product_id', 'category_id', 'category_name']);
        });
        Schema::table('payment_attempts', function (Blueprint $table): void {
            $table->dropIndex(['environment', 'applied_at']);
            $table->dropColumn('environment');
        });
        Schema::table('orders', fn (Blueprint $table) => $table->dropIndex(['created_at', 'id']));
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('business_settings');
    }
};
