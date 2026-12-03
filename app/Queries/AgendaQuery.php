<?php

namespace App\Queries;

use App\Models\Appointment;
use App\Models\Barber;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Citas de un barbero en un rango (día o semana). Compartido por web y API. */
class AgendaQuery
{
    /** @return array{0: Carbon, 1: Carbon} */
    public static function range(string $view, ?string $date): array
    {
        // Fecha inválida en la URL -> hoy (en vez de error 500).
        $day = $date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) ? Carbon::parse($date) : today();

        return $view === 'week'
            ? [$day->copy()->startOfWeek(Carbon::MONDAY), $day->copy()->endOfWeek(Carbon::SUNDAY)]
            : [$day->copy()->startOfDay(), $day->copy()->endOfDay()];
    }

    public static function for(Barber $barber, Carbon $from, Carbon $to): Collection
    {
        return Appointment::query()
            ->where('barber_id', $barber->id)
            ->whereBetween('starts_at', [$from, $to])
            ->where('status', '!=', 'cancelled')
            ->with('client', 'service', 'barber.user')
            ->orderBy('starts_at')
            ->get();
    }
}
