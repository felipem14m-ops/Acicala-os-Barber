<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_category_id' => ProductCategory::factory(),
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'photo_path' => 'products/demo.png',
            'price' => 35000,
            'cost' => 20000,
            'min_stock' => 2,
            'is_active' => true,
        ];
    }

    public function withStock(int $stock): static
    {
        return $this->afterCreating(fn (Product $product) => $product->forceFill(['stock' => $stock])->save());
    }
}
