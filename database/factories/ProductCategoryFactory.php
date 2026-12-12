<?php

namespace Database\Factories;

use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProductCategory> */
class ProductCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Ceras', 'Minoxidil', 'Lociones', 'Relojes', 'Shampoo', 'Aceites para barba']),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
