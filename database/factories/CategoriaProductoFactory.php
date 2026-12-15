<?php

namespace Database\Factories;

use App\Models\CategoriaProducto;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CategoriaProducto> */
class CategoriaProductoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Ceras', 'Minoxidil', 'Lociones', 'Relojes', 'Shampoo', 'Aceites para barba']),
            'description' => fake()->sentence(),
            'activo' => true,
        ];
    }
}
