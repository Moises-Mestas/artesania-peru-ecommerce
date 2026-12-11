<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('predictive_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('source', 12)->unique();
            $table->date('as_of');
            $table->timestampTz('trained_at');
            $table->unsignedSmallInteger('min_days');
            $table->unsignedSmallInteger('min_activity');
            $table->string('model_path')->nullable();
        });
        Schema::create('predictive_series', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('predictive_run_id')->constrained()->cascadeOnDelete();
            $table->string('scope', 12);
            $table->unsignedBigInteger('entity_id');
            $table->json('result');
            $table->unique(['predictive_run_id', 'scope', 'entity_id']);
        });
        Schema::create('predictive_demo_days', function (Blueprint $table): void {
            $table->date('day');
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('category_id');
            $table->unsignedInteger('units');
            $table->unsignedInteger('sales');
            $table->unsignedBigInteger('revenue');
            $table->primary(['day', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('predictive_demo_days');
        Schema::dropIfExists('predictive_series');
        Schema::dropIfExists('predictive_runs');
    }
};
