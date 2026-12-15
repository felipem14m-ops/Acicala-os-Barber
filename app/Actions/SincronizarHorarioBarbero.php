<?php

namespace App\Actions;

use App\Models\Barbero;
use Illuminate\Support\Facades\DB;

/** Reemplaza el horario semanal completo (días + descansos) de un barbero. */
class SincronizarHorarioBarbero
{
    public function handle(Barbero $barber, array $days): void
    {
        DB::transaction(function () use ($barber, $days) {
            $barber->schedules()->delete(); // los descansos caen en cascada

            foreach ($days as $day) {
                $schedule = $barber->schedules()->create([
                    'dia_semana' => $day['dia_semana'],
                    'hora_inicio' => $day['hora_inicio'],
                    'hora_fin' => $day['hora_fin'],
                ]);

                foreach ($day['breaks'] ?? [] as $break) {
                    $schedule->breaks()->create($break);
                }
            }
        });
    }

    public static function present(Barbero $barber): array
    {
        return $barber->schedules()->with('breaks')->orderBy('dia_semana')->get()
            ->map(fn ($s) => [
                'dia_semana' => $s->dia_semana,
                'hora_inicio' => substr($s->hora_inicio, 0, 5),
                'hora_fin' => substr($s->hora_fin, 0, 5),
                'breaks' => $s->breaks->map(fn ($b) => [
                    'hora_inicio' => substr($b->hora_inicio, 0, 5),
                    'hora_fin' => substr($b->hora_fin, 0, 5),
                ])->values(),
            ])->values()->all();
    }
}
