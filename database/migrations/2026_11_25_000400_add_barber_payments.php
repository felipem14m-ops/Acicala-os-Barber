<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pagos a barberos:
 * - barbers.commission_rate: % del precio de cada corte que se queda el barbero (el resto es de la barbería).
 * - appointments.barber_share: lo que le corresponde al barbero por esa cita, congelado al marcarla atendida
 *   (si luego cambia su %, las citas ya atendidas no cambian).
 * - barber_payouts: cada pago / liquidación que el admin le hace a un barbero.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barbers', function (Blueprint $table) {
            $table->unsignedTinyInteger('commission_rate')->default(50)->after('is_active');
        });

        Schema::create('barber_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barber_id')->constrained()->restrictOnDelete();
            $table->date('period_from');
            $table->date('period_to');
            $table->unsignedInteger('appointments_count');
            $table->unsignedInteger('gross');          // total cobrado a los clientes
            $table->unsignedInteger('barber_amount');  // pagado al barbero
            $table->unsignedInteger('shop_amount');    // queda para la barbería
            $table->string('method', 30);
            $table->string('reference', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('paid_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['barber_id', 'paid_at']);
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->unsignedInteger('barber_share')->nullable()->after('price');
            $table->foreignId('payout_id')->nullable()->after('barber_share')->constrained('barber_payouts')->nullOnDelete();
        });

        // Citas ya atendidas: se calcula su parte con el % por defecto (50 %).
        DB::table('appointments')->where('status', 'completed')->update(['barber_share' => DB::raw('ROUND(price * 0.5)')]);
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payout_id');
            $table->dropColumn('barber_share');
        });
        Schema::dropIfExists('barber_payouts');
        Schema::table('barbers', function (Blueprint $table) {
            $table->dropColumn('commission_rate');
        });
    }
};
