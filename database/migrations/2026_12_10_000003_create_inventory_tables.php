<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->unsignedInteger('minimum_stock')->default(0);
        });

        Schema::table('product_variants', function (Blueprint $table): void {
            $table->unique(['product_id', 'id']);
        });

        Schema::create('inventory_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('variant_id')->nullable()->unique();
            $table->foreign(['product_id', 'variant_id'])->references(['product_id', 'id'])
                ->on('product_variants')->restrictOnDelete();
            $table->unsignedInteger('on_hand')->default(0);
            $table->unsignedInteger('reserved')->default(0);
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX inventory_items_simple_product_unique ON inventory_items (product_id) WHERE variant_id IS NULL');

        Schema::create('inventory_reservations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained()->restrictOnDelete();
            $table->uuid('reference');
            $table->unsignedInteger('quantity');
            $table->timestampTz('released_at')->nullable();
            $table->timestamps();
            $table->unique(['inventory_item_id', 'reference']);
        });

        Schema::create('inventory_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('inventory_reservation_id')->nullable()->constrained()->restrictOnDelete();
            $table->uuid('request_id')->nullable();
            $table->enum('type', ['entry', 'exit', 'adjustment', 'reservation', 'release']);
            $table->integer('quantity_delta');
            $table->integer('reserved_delta')->default(0);
            $table->unsignedInteger('on_hand_after');
            $table->unsignedInteger('reserved_after');
            $table->string('responsible');
            $table->string('reason', 400);
            $table->timestampTz('created_at')->useCurrent();
            $table->unique(['inventory_item_id', 'request_id']);
            $table->index(['inventory_item_id', 'id']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE products ADD CONSTRAINT products_minimum_stock_nonnegative CHECK (minimum_stock >= 0)');
            DB::statement('ALTER TABLE inventory_items ADD CONSTRAINT inventory_items_valid_balances CHECK (reserved >= 0 AND on_hand >= reserved)');
            DB::statement('ALTER TABLE inventory_reservations ADD CONSTRAINT inventory_reservations_positive_quantity CHECK (quantity > 0)');
            DB::statement('ALTER TABLE inventory_movements ADD CONSTRAINT inventory_movements_valid_balances CHECK (reserved_after >= 0 AND on_hand_after >= reserved_after AND (quantity_delta <> 0 OR reserved_delta <> 0))');
        }

        $simpleProducts = DB::table('products')->select('products.id')
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('product_variants')
                ->whereColumn('product_variants.product_id', 'products.id'));
        DB::table('inventory_items')->insertUsing(['product_id'], $simpleProducts);
        DB::table('inventory_items')->insertUsing(['product_id', 'variant_id'], DB::table('product_variants')->select('product_id', 'id'));
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_reservations');
        Schema::dropIfExists('inventory_items');

        Schema::table('product_variants', fn (Blueprint $table) => $table->dropUnique(['product_id', 'id']));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('minimum_stock'));
    }
};
