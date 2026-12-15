<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Métodos de pago de las ventas de productos. Cada venta (movimiento "sale")
 * guarda con qué se pagó y, si aplica, la referencia de la transacción.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('description', 200)->nullable();
            $table->boolean('is_cash')->default(false);
            $table->boolean('requires_reference')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            // Trazabilidad: quién lo creó y quién lo modificó por última vez.
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $now = now();
        DB::table('payment_methods')->insert([
            ['name' => 'Efectivo', 'description' => 'Pago en caja', 'is_cash' => true, 'requires_reference' => false, 'sort_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Nequi', 'description' => 'Transferencia por Nequi', 'is_cash' => false, 'requires_reference' => true, 'sort_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Daviplata', 'description' => 'Transferencia por Daviplata', 'is_cash' => false, 'requires_reference' => true, 'sort_order' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Tarjeta', 'description' => 'Débito o crédito (datáfono)', 'is_cash' => false, 'requires_reference' => false, 'sort_order' => 4, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Transferencia bancaria', 'description' => 'Bre-B, PSE u otra transferencia', 'is_cash' => false, 'requires_reference' => true, 'sort_order' => 5, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->foreignId('payment_method_id')->nullable()->after('unit_price')->constrained()->nullOnDelete();
            // Copia del nombre: el historial sigue legible aunque el método se renombre o elimine.
            $table->string('payment_method_name', 60)->nullable()->after('payment_method_id');
            $table->string('payment_reference', 60)->nullable()->after('payment_method_name');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_method_id');
            $table->dropColumn(['payment_method_name', 'payment_reference']);
        });
        Schema::dropIfExists('payment_methods');
    }
};
