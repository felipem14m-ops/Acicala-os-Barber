<?php

namespace Database\Factories;

use App\Models\Servicio;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Servicio> */
class ServicioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Corte clásico', 'Barba', 'Corte + barba', 'Cejas']),
            'description' => fake()->sentence(),
            'duracion_minutos' => 30,
            'price' => 25000,
            'activo' => true,
        ];
    }
}
