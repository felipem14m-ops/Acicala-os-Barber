<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            // Se asigna tras insertar a partir del id autoincremental (PRD-00001).
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('product_category_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('description', 500)->nullable();
            $table->string('photo_path');
            $table->unsignedInteger('price');
            $table->unsignedInteger('cost')->nullable();
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('min_stock')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
