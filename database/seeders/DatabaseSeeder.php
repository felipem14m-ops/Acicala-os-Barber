<?php

namespace Database\Seeders;

use App\Models\Barber;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Datos de demo. Contraseña de todos: "password". */
    public function run(): void
    {
        User::factory()->admin()->create(['name' => 'Administrador', 'email' => 'admin@barberia.test']);
        User::factory()->create(['name' => 'Cliente Demo', 'email' => 'cliente@barberia.test']);

        $services = collect([
            ['name' => 'Corte clásico', 'duration_minutes' => 30, 'price' => 25000, 'description' => 'Corte a tijera o máquina con acabado.'],
            ['name' => 'Arreglo de barba', 'duration_minutes' => 20, 'price' => 15000, 'description' => 'Perfilado con toalla caliente.'],
            ['name' => 'Corte + barba', 'duration_minutes' => 45, 'price' => 35000, 'description' => 'El combo completo.'],
            ['name' => 'Cejas', 'duration_minutes' => 15, 'price' => 8000, 'description' => 'Perfilado de cejas.'],
        ])->map(fn ($s) => Service::create($s));

        foreach ([
            ['Carlos Pérez', 'carlos@barberia.test', 'Degradados y diseños', 8],
            ['Juan Gómez', 'juan@barberia.test', 'Barba clásica y toalla caliente', 5],
        ] as [$name, $email, $specialty, $years]) {
            $barber = Barber::factory()
                ->state(['specialty' => $specialty, 'years_experience' => $years])
                ->withDefaultSchedule()
                ->for(User::factory()->barber()->state(['name' => $name, 'email' => $email]))
                ->create();
            $barber->services()->sync($services->pluck('id'));
        }
    }
}
