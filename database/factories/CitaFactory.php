<?php

namespace Database\Factories;

use App\Enums\EstadoCita;
use App\Models\Barbero;
use App\Models\Cita;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Cita> */
class CitaFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->addDay()->setTime(10, 0);

        return [
            'cliente_id' => Usuario::factory(),
            'barbero_id' => Barbero::factory(),
            'servicio_id' => Servicio::factory(),
            'inicia_en' => $start,
            'termina_en' => $start->copy()->addMinutes(30),
            'status' => EstadoCita::Confirmed,
            'price' => 25000,
        ];
    }
}
