<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Calcula los horarios libres de un barbero para un servicio en una fecha.
 *
 * Disponible = horario laboral del día
 *            - descansos
 *            - días bloqueados
 *            - citas activas (pendientes / confirmadas)
 *            - horas pasadas o dentro del aviso mínimo
 * Los inicios se ofrecen cada `barberia.slot_interval` minutos y el servicio
 * completo (su duración) debe caber sin cruzarse con nada.
 */
class AvailabilityService
{
    /**
     * @return Collection<int, array{start: string, end: string, label: string}>
     */
    public function slotsFor(Barber $barber, Service $service, Carbon|string $date, ?int $ignoreAppointmentId = null): Collection
    {
        $date = Carbon::parse($date)->startOfDay();

        if (! $this->isBookableDate($date) || ! $barber->is_active || ! $service->is_active) {
            return collect();
        }

        if ($barber->blockedDays()->whereDate('date', $date)->exists()) {
            return collect();
        }

        $schedule = $barber->schedules()->with('breaks')->where('day_of_week', $date->dayOfWeek)->first();
        if (! $schedule) {
            return collect();
        }

        $dayStart = $date->copy()->setTimeFromTimeString($schedule->start_time);
        $dayEnd = $date->copy()->setTimeFromTimeString($schedule->end_time);

        // Intervalos ocupados: descansos + citas.
        $busy = $schedule->breaks->map(fn ($b) => [
            $date->copy()->setTimeFromTimeString($b->start_time),
            $date->copy()->setTimeFromTimeString($b->end_time),
        ]);

        $appointments = Appointment::query()
            ->where('barber_id', $barber->id)
            ->blocking()
            ->overlapping($dayStart, $dayEnd)
            ->when($ignoreAppointmentId, fn ($q) => $q->whereKeyNot($ignoreAppointmentId))
            ->get(['starts_at', 'ends_at']);

        $busy = $busy->merge($appointments->map(fn ($a) => [$a->starts_at, $a->ends_at]));

        $earliest = now()->addMinutes(config('barberia.min_booking_notice_minutes'));
        $interval = max(5, (int) config('barberia.slot_interval'));
        $duration = $service->duration_minutes;

        $slots = collect();
        for ($start = $dayStart->copy(); $start->copy()->addMinutes($duration)->lte($dayEnd); $start->addMinutes($interval)) {
            $end = $start->copy()->addMinutes($duration);

            if ($start->lt($earliest)) {
                continue;
            }

            $collides = $busy->contains(fn ($range) => $start->lt($range[1]) && $end->gt($range[0]));
            if ($collides) {
                continue;
            }

            $slots->push([
                'start' => $start->toIso8601String(),
                'end' => $end->toIso8601String(),
                'label' => $start->format('g:i a'),
            ]);
        }

        return $slots;
    }

    public function isSlotAvailable(Barber $barber, Service $service, Carbon $start, ?int $ignoreAppointmentId = null): bool
    {
        return $this->slotsFor($barber, $service, $start, $ignoreAppointmentId)
            ->contains(fn ($slot) => Carbon::parse($slot['start'])->equalTo($start));
    }

    public function isBookableDate(Carbon $date): bool
    {
        $today = now()->startOfDay();

        return $date->gte($today) && $date->lte($today->copy()->addDays(config('barberia.booking_horizon_days')));
    }
}
