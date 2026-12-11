<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_lines', fn (Blueprint $table) => $table->index('order_id'));
        Schema::table('inventory_movements', fn (Blueprint $table) => $table->index('created_at'));
    }

    public function down(): void
    {
        Schema::table('inventory_movements', fn (Blueprint $table) => $table->dropIndex(['created_at']));
        Schema::table('order_lines', fn (Blueprint $table) => $table->dropIndex(['order_id']));
    }
};
