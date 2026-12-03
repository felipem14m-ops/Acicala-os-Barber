<?php

namespace App\Queries;

use App\Enums\AppointmentStatus;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BarberPayout;
use App\Services\ImageStorage;
use App\Services\PayoutService;
use App\Services\PerformanceSeries;
use Illuminate\Support\Carbon;

/** Datos del panel del administrador y de "Pagos a barberos" (web y API). */
class AdminDashboard
{
    public function __construct(private PerformanceSeries $series, private PayoutService $payouts) {}

    /**
     * Rango de fechas del panel: por defecto el mes actual, máximo un año.
     *
     * @param  array{from?: ?string, to?: ?string}  $filters
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function range(array $filters): array
    {
        $from = Carbon::parse($filters['from'] ?? today()->startOfMonth())->startOfDay();
        $to = Carbon::parse($filters['to'] ?? today()->endOfMonth())->endOfDay();
        if ($from->diffInDays($to) > 366) {
            $to = $from->copy()->addYear()->endOfDay();
        }

        return [$from, $to];
    }

    /** @return array<string, mixed> */
    public function build(Carbon $from, Carbon $to): array
    {
        $base = Appointment::query()->whereBetween('starts_at', [$from, $to]);

        $byStatus = (clone $base)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $income = (clone $base)->where('status', AppointmentStatus::Completed)->sum('price');

        return [
            'filters' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'stats' => [
                'total' => $byStatus->sum(),
                'completed' => (int) ($byStatus['completed'] ?? 0),
                'cancelled' => (int) ($byStatus['cancelled'] ?? 0),
                'no_show' => (int) ($byStatus['no_show'] ?? 0),
                'upcoming' => (int) (($byStatus['confirmed'] ?? 0) + ($byStatus['pending'] ?? 0)),
                'income' => (int) $income,
            ],
            'occupancy' => $this->occupancy($from, $to),
            // Gráfica de rendimiento de toda la barbería.
            'performance' => $this->series->build(),
            'split' => $this->payouts->earnings(null, $from, $to),
            'today' => AppointmentResource::collection(
                Appointment::with('client', 'barber.user', 'service')
                    ->whereDate('starts_at', today())->blocking()->orderBy('starts_at')->get()
            )->resolve(),
        ];
    }

    /**
     * Resumen de pagos a barberos del mes: pendiente por barbero, historial y totales.
     *
     * @return array<string, mixed>
     */
    public function payments(Carbon $month, ?int $barberId): array
    {
        $barbers = Barber::with('user')->get()->map(fn (Barber $b) => [
            'id' => $b->id,
            'name' => $b->user->name,
            'photo_url' => ImageStorage::url($b->photo_path),
            'is_active' => $b->is_active && $b->user->is_active,
            'commission_rate' => $b->commission_rate,
            'pending' => $this->payouts->pendingSummary($b),
            'month' => $this->payouts->earnings($b, $month->copy(), $month->copy()->endOfMonth()),
            'last_paid_at' => $b->payouts()->value('paid_at')?->toIso8601String(),
        ])
            ->filter(fn ($b) => $b['is_active'] || $b['pending']['count'] > 0)
            ->sortByDesc(fn ($b) => $b['pending']['barber_amount'])
            ->values();

        $history = BarberPayout::with('barber.user', 'creator')
            ->when($barberId, fn ($q, $id) => $q->where('barber_id', $id))
            ->whereBetween('paid_at', [$month->copy(), $month->copy()->endOfMonth()])
            ->latest('paid_at')
            ->get()
            ->map->toRow();

        return [
            'filters' => ['barber_id' => $barberId, 'month' => $month->format('Y-m')],
            'barbers' => $barbers,
            'history' => $history,
            'methods' => collect(BarberPayout::METHODS)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            'totals' => [
                'month' => $this->payouts->earnings(null, $month->copy(), $month->copy()->endOfMonth()),
                'pending' => [
                    'barber_amount' => $barbers->sum('pending.barber_amount'),
                    'count' => $barbers->sum('pending.count'),
                ],
                'paid_month' => (int) $history->sum('barber_amount'),
            ],
        ];
    }

    /** % de minutos reservados vs. minutos laborables, por barbero. */
    private function occupancy(Carbon $from, Carbon $to): array
    {
        return Barber::active()->with('user', 'schedules.breaks', 'blockedDays')->get()->map(function (Barber $barber) use ($from, $to) {
            $available = 0;
            $blocked = $barber->blockedDays->map(fn ($d) => $d->date->toDateString())->all();

            for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
                if (in_array($day->toDateString(), $blocked, true)) {
                    continue;
                }
                $schedule = $barber->schedules->firstWhere('day_of_week', $day->dayOfWeek);
                if (! $schedule) {
                    continue;
                }
                $minutes = Carbon::parse($schedule->start_time)->diffInMinutes(Carbon::parse($schedule->end_time));
                foreach ($schedule->breaks as $break) {
                    $minutes -= Carbon::parse($break->start_time)->diffInMinutes(Carbon::parse($break->end_time));
                }
                $available += $minutes;
            }

            $booked = $barber->appointments()
                ->whereBetween('starts_at', [$from, $to])
                ->whereIn('status', ['confirmed', 'pending', 'completed'])
                ->get(['starts_at', 'ends_at'])
                ->sum(fn ($a) => $a->starts_at->diffInMinutes($a->ends_at));

            return [
                'barber' => $barber->user->name,
                'booked_minutes' => (int) $booked,
                'available_minutes' => (int) $available,
                'percent' => $available > 0 ? round($booked / $available * 100, 1) : 0,
            ];
        })->values()->all();
    }
}
