<?php

namespace Database\Factories;

use App\Models\MetodoPago;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MetodoPago> */
class MetodoPagoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('Billetera ??##'),
            'description' => fake()->sentence(4),
            'es_efectivo' => false,
            'requiere_referencia' => false,
            'activo' => true,
            'orden' => fake()->numberBetween(10, 99),
        ];
    }

    public function cash(): static
    {
        return $this->state(['es_efectivo' => true]);
    }

    public function withReference(): static
    {
        return $this->state(['requiere_referencia' => true]);
    }

    public function inactive(): static
    {
        return $this->state(['activo' => false]);
    }
}
