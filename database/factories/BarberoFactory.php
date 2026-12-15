<?php

namespace Database\Factories;

use App\Models\Barbero;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Barbero> */
class BarberoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'usuario_id' => Usuario::factory()->barber(),
            'bio' => fake()->sentence(),
            'activo' => true,
        ];
    }

    /** Lunes a sábado 9:00-19:00 con almuerzo 13:00-14:00. */
    public function withDefaultSchedule(): static
    {
        return $this->afterCreating(function (Barbero $barber) {
            foreach (range(1, 6) as $day) {
                $schedule = $barber->schedules()->create([
                    'dia_semana' => $day, 'hora_inicio' => '09:00', 'hora_fin' => '19:00',
                ]);
                $schedule->breaks()->create(['hora_inicio' => '13:00', 'hora_fin' => '14:00']);
            }
        });
    }
}
