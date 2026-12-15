<?php

namespace Database\Factories;

use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PaymentMethod> */
class PaymentMethodFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('Billetera ??##'),
            'description' => fake()->sentence(4),
            'is_cash' => false,
            'requires_reference' => false,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(10, 99),
        ];
    }

    public function cash(): static
    {
        return $this->state(['is_cash' => true]);
    }

    public function withReference(): static
    {
        return $this->state(['requires_reference' => true]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
