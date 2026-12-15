<?php

namespace App\Queries;

use App\Enums\EstadoCita;
use App\Http\Resources\CitaResource;
use App\Models\Barbero;
use App\Models\Cita;
use App\Models\PagoBarbero;
use App\Services\AlmacenImagenes;
use App\Services\PagoBarberoService;
use App\Services\SerieRendimiento;
use Illuminate\Support\Carbon;

/** Datos del panel del administrador y de "Pagos a barberos" (web y API). */
class PanelAdmin
{
    public function __construct(private SerieRendimiento $series, private PagoBarberoService $payouts) {}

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
        $base = Cita::query()->whereBetween('inicia_en', [$from, $to]);

        $byStatus = (clone $base)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $income = (clone $base)->where('status', EstadoCita::Completed)->sum('price');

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
            'today' => CitaResource::collection(
                Cita::with('client', 'barber.user', 'service')
                    ->whereDate('inicia_en', today())->blocking()->orderBy('inicia_en')->get()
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
        $barbers = Barbero::with('user')->get()->map(fn (Barbero $b) => [
            'id' => $b->id,
            'name' => $b->user->name,
            'photo_url' => AlmacenImagenes::url($b->ruta_foto),
            'activo' => $b->activo && $b->user->activo,
            'porcentaje_comision' => $b->porcentaje_comision,
            'pending' => $this->payouts->pendingSummary($b),
            'month' => $this->payouts->earnings($b, $month->copy(), $month->copy()->endOfMonth()),
            'last_paid_at' => $b->payouts()->value('pagado_en')?->toIso8601String(),
        ])
            ->filter(fn ($b) => $b['activo'] || $b['pending']['count'] > 0)
            ->sortByDesc(fn ($b) => $b['pending']['monto_barbero'])
            ->values();

        $history = PagoBarbero::with('barber.user', 'creator')
            ->when($barberId, fn ($q, $id) => $q->where('barbero_id', $id))
            ->whereBetween('pagado_en', [$month->copy(), $month->copy()->endOfMonth()])
            ->latest('pagado_en')
            ->get()
            ->map->toRow();

        return [
            'filters' => ['barbero_id' => $barberId, 'month' => $month->format('Y-m')],
            'barbers' => $barbers,
            'history' => $history,
            'methods' => collect(PagoBarbero::METHODS)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            'totals' => [
                'month' => $this->payouts->earnings(null, $month->copy(), $month->copy()->endOfMonth()),
                'pending' => [
                    'monto_barbero' => $barbers->sum('pending.monto_barbero'),
                    'count' => $barbers->sum('pending.count'),
                ],
                'paid_month' => (int) $history->sum('monto_barbero'),
            ],
        ];
    }

    /** % de minutos reservados vs. minutos laborables, por barbero. */
    private function occupancy(Carbon $from, Carbon $to): array
    {
        return Barbero::active()->with('user', 'schedules.breaks', 'blockedDays')->get()->map(function (Barbero $barber) use ($from, $to) {
            $available = 0;
            $blocked = $barber->blockedDays->map(fn ($d) => $d->date->toDateString())->all();

            for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
                if (in_array($day->toDateString(), $blocked, true)) {
                    continue;
                }
                $schedule = $barber->schedules->firstWhere('dia_semana', $day->dayOfWeek);
                if (! $schedule) {
                    continue;
                }
                $minutes = Carbon::parse($schedule->hora_inicio)->diffInMinutes(Carbon::parse($schedule->hora_fin));
                foreach ($schedule->breaks as $break) {
                    $minutes -= Carbon::parse($break->hora_inicio)->diffInMinutes(Carbon::parse($break->hora_fin));
                }
                $available += $minutes;
            }

            $booked = $barber->appointments()
                ->whereBetween('inicia_en', [$from, $to])
                ->whereIn('status', ['confirmed', 'pending', 'completed'])
                ->get(['inicia_en', 'termina_en'])
                ->sum(fn ($a) => $a->inicia_en->diffInMinutes($a->termina_en));

            return [
                'barber' => $barber->user->name,
                'booked_minutes' => (int) $booked,
                'available_minutes' => (int) $available,
                'percent' => $available > 0 ? round($booked / $available * 100, 1) : 0,
            ];
        })->values()->all();
    }
}
