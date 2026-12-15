<?php

namespace Database\Factories;

use App\Models\CategoriaProducto;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Producto> */
class ProductoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'categoria_producto_id' => CategoriaProducto::factory(),
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'ruta_foto' => 'products/demo.png',
            'price' => 35000,
            'cost' => 20000,
            'stock_minimo' => 2,
            'activo' => true,
        ];
    }

    public function withStock(int $stock): static
    {
        return $this->afterCreating(fn (Producto $product) => $product->forceFill(['stock' => $stock])->save());
    }
}
