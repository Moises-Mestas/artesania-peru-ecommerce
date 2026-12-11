<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->index(['status', 'id']));
        Schema::table('order_events', fn (Blueprint $table) => $table->index(['order_id', 'id']));
    }

    public function down(): void
    {
        Schema::table('order_events', fn (Blueprint $table) => $table->dropIndex(['order_id', 'id']));
        Schema::table('orders', fn (Blueprint $table) => $table->dropIndex(['status', 'id']));
    }
};
