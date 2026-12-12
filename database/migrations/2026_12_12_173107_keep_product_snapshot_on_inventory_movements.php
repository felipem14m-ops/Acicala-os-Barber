<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El historial de inventario sobrevive a la eliminación del producto:
 * cada movimiento guarda una copia del código y nombre, y product_id pasa a null.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->string('product_code', 20)->nullable()->after('product_id');
            $table->string('product_name', 120)->nullable()->after('product_code');
        });

        DB::table('inventory_movements')->orderBy('id')->each(function (object $movement) {
            $product = DB::table('products')->where('id', $movement->product_id)->first(['code', 'name']);
            DB::table('inventory_movements')->where('id', $movement->id)->update([
                'product_code' => $product?->code,
                'product_name' => $product?->name,
            ]);
        });

        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->foreignId('product_id')->nullable()->change();
            $table->foreign('product_id')->references('id')->on('products')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropColumn(['product_code', 'product_name']);
        });
        DB::table('inventory_movements')->whereNull('product_id')->delete();
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable(false)->change();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });
    }
};
