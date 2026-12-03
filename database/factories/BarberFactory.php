<?php

namespace Database\Factories;

use App\Models\Barber;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Barber> */
class BarberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->barber(),
            'bio' => fake()->sentence(),
            'is_active' => true,
        ];
    }

    /** Lunes a sábado 9:00-19:00 con almuerzo 13:00-14:00. */
    public function withDefaultSchedule(): static
    {
        return $this->afterCreating(function (Barber $barber) {
            foreach (range(1, 6) as $day) {
                $schedule = $barber->schedules()->create([
                    'day_of_week' => $day, 'start_time' => '09:00', 'end_time' => '19:00',
                ]);
                $schedule->breaks()->create(['start_time' => '13:00', 'end_time' => '14:00']);
            }
        });
    }
}
