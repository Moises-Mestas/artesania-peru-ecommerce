<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', fn (Blueprint $table) => $table->string('finish', 80)->nullable());
        Schema::table('order_lines', fn (Blueprint $table) => $table->string('variant', 340)->nullable()->change());
    }

    public function down(): void
    {
        Schema::table('product_variants', fn (Blueprint $table) => $table->dropColumn('finish'));
        // Las líneas históricas pueden contener etiquetas de más de 255 caracteres.
    }
};
