<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Service> */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Corte clásico', 'Barba', 'Corte + barba', 'Cejas']),
            'description' => fake()->sentence(),
            'duration_minutes' => 30,
            'price' => 25000,
            'is_active' => true,
        ];
    }
}
