<?php

namespace Database\Seeders;

use App\Models\Barbero;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Datos de demo. Contraseña de todos: "password". */
    public function run(): void
    {
        Usuario::factory()->admin()->create(['name' => 'Administrador', 'email' => 'admin@barberia.test']);
        Usuario::factory()->create(['name' => 'Cliente Demo', 'email' => 'cliente@barberia.test']);

        $services = collect([
            ['name' => 'Corte clásico', 'duracion_minutos' => 30, 'price' => 25000, 'description' => 'Corte a tijera o máquina con acabado.'],
            ['name' => 'Arreglo de barba', 'duracion_minutos' => 20, 'price' => 15000, 'description' => 'Perfilado con toalla caliente.'],
            ['name' => 'Corte + barba', 'duracion_minutos' => 45, 'price' => 35000, 'description' => 'El combo completo.'],
            ['name' => 'Cejas', 'duracion_minutos' => 15, 'price' => 8000, 'description' => 'Perfilado de cejas.'],
        ])->map(fn ($s) => Servicio::create($s));

        foreach ([
            ['Carlos Pérez', 'carlos@barberia.test', 'Degradados y diseños', 8],
            ['Juan Gómez', 'juan@barberia.test', 'Barba clásica y toalla caliente', 5],
        ] as [$name, $email, $specialty, $years]) {
            $barber = Barbero::factory()
                ->state(['specialty' => $specialty, 'anios_experiencia' => $years])
                ->withDefaultSchedule()
                ->for(Usuario::factory()->barber()->state(['name' => $name, 'email' => $email]), 'user')
                ->create();
            $barber->services()->sync($services->pluck('id'));
        }
    }
}
