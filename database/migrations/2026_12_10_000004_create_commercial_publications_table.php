<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commercial_publications', function (Blueprint $table): void {
            $table->id();
            $table->enum('type', ['banner', 'announcement', 'promotion']);
            $table->enum('status', ['draft', 'published', 'inactive'])->default('draft');
            $table->string('title', 140);
            $table->text('description')->nullable();
            $table->string('link_url', 2048)->nullable();
            $table->string('image_path')->nullable();
            $table->string('image_alt', 180)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'type', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commercial_publications');
    }
};
