<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Perfil público del barbero, portafolio de cortes y calificaciones de clientes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barbers', function (Blueprint $table) {
            $table->string('specialty', 100)->nullable()->after('bio');   // Ej: "Degradados y barba"
            $table->unsignedTinyInteger('years_experience')->nullable()->after('specialty');
            $table->string('instagram', 60)->nullable()->after('years_experience');
        });

        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barber_id')->constrained()->cascadeOnDelete();
            $table->string('image_path');
            $table->string('caption', 120)->nullable();
            $table->timestamps();

            $table->index(['barber_id', 'created_at']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            // Una sola calificación por cita: así solo opina quien de verdad fue atendido.
            $table->foreignId('appointment_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('barber_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1 a 5
            $table->string('comment', 500)->nullable();
            $table->timestamps();

            $table->index(['barber_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('portfolio_items');
        Schema::table('barbers', function (Blueprint $table) {
            $table->dropColumn(['specialty', 'years_experience', 'instagram']);
        });
    }
};
