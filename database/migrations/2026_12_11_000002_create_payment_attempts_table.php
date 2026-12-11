<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->uuid('reference')->unique();
            $table->uuid('client_key');
            $table->string('status', 24);
            $table->string('method', 24);
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3);
            $table->string('provider_order_id', 64)->nullable()->unique();
            $table->string('provider_payment_id', 64)->nullable()->unique();
            $table->string('provider_status', 48)->nullable();
            $table->string('provider_detail', 80)->nullable();
            $table->string('provider_updated_at', 40)->nullable();
            $table->unsignedBigInteger('refunded_amount')->default(0);
            $table->uuid('refund_key')->nullable()->unique();
            $table->timestampTz('applied_at')->nullable();
            $table->timestampTz('last_checked_at')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'client_key']);
            $table->index(['status', 'last_checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_attempts');
    }
};
