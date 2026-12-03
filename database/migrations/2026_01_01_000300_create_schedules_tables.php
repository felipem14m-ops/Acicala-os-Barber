<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Horario laboral semanal: un registro por día trabajado.
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barber_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0 = domingo ... 6 = sábado
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();
            $table->unique(['barber_id', 'day_of_week']);
        });

        // Descansos dentro del horario (almuerzo, etc.).
        Schema::create('schedule_breaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained()->cascadeOnDelete();
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();
        });

        // Días bloqueados (vacaciones, incapacidad, festivos).
        Schema::create('blocked_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barber_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('reason')->nullable();
            $table->timestamps();
            $table->unique(['barber_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_days');
        Schema::dropIfExists('schedule_breaks');
        Schema::dropIfExists('schedules');
    }
};
