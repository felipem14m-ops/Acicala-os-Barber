<?php

namespace App\Actions;

use App\Models\Barber;
use Illuminate\Support\Facades\DB;

/** Reemplaza el horario semanal completo (días + descansos) de un barbero. */
class SyncBarberSchedule
{
    public function handle(Barber $barber, array $days): void
    {
        DB::transaction(function () use ($barber, $days) {
            $barber->schedules()->delete(); // los descansos caen en cascada

            foreach ($days as $day) {
                $schedule = $barber->schedules()->create([
                    'day_of_week' => $day['day_of_week'],
                    'start_time' => $day['start_time'],
                    'end_time' => $day['end_time'],
                ]);

                foreach ($day['breaks'] ?? [] as $break) {
                    $schedule->breaks()->create($break);
                }
            }
        });
    }

    public static function present(Barber $barber): array
    {
        return $barber->schedules()->with('breaks')->orderBy('day_of_week')->get()
            ->map(fn ($s) => [
                'day_of_week' => $s->day_of_week,
                'start_time' => substr($s->start_time, 0, 5),
                'end_time' => substr($s->end_time, 0, 5),
                'breaks' => $s->breaks->map(fn ($b) => [
                    'start_time' => substr($b->start_time, 0, 5),
                    'end_time' => substr($b->end_time, 0, 5),
                ])->values(),
            ])->values()->all();
    }
}
