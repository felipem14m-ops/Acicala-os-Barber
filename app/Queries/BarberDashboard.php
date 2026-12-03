<?php

namespace App\Queries;

use App\Enums\AppointmentStatus;
use App\Http\Resources\AppointmentResource;
use App\Http\Resources\BarberResource;
use App\Models\Appointment;
use App\Models\Barber;
use App\Services\PayoutService;
use App\Services\PerformanceSeries;
use Illuminate\Support\Carbon;

/**
 * Datos del inicio del barbero (web y API): próximas citas, cortes por día,
 * ganancias y su tarjeta de perfil.
 */
class BarberDashboard
{
    private const DAYS = 14;

    public function __construct(private PerformanceSeries $series, private PayoutService $payouts) {}

    /** @return array<string, mixed> */
    public function build(Barber $barber): array
    {
        $barber->loadMissing('user')->loadAvg('reviews', 'rating')->loadCount('reviews');
        $mine = fn () => Appointment::query()->where('barber_id', $barber->id);
        $completed = fn () => $mine()->where('status', AppointmentStatus::Completed);

        // Cortes y ganancias por día (últimos 14 días, incluidos los días sin cortes).
        $from = today()->subDays(self::DAYS - 1);
        $perDay = $completed()
            ->where('starts_at', '>=', $from)
            ->get(['starts_at', 'price', 'barber_share'])
            ->groupBy(fn ($a) => $a->starts_at->toDateString());

        $daily = collect(range(0, self::DAYS - 1))->map(function ($i) use ($from, $perDay, $barber) {
            $date = $from->copy()->addDays($i)->toDateString();
            $items = $perDay->get($date, collect());

            // Si la cita aún no tiene su parte congelada, se calcula con el % actual (igual que en Ganancias y Pagos).
            return ['date' => $date, 'cuts' => $items->count(), 'earnings' => (int) $items->sum(fn ($a) => $a->barber_share ?? $barber->shareOf($a->price))];
        });

        // Ganancias = SU parte (comisión) de los cortes atendidos.
        $shareSql = 'COALESCE(barber_share, ROUND(price * ? / 100))';
        $sumSince = fn (?Carbon $since) => (int) $completed()
            ->when($since, fn ($q) => $q->where('starts_at', '>=', $since))
            ->selectRaw("SUM({$shareSql}) as total", [$barber->commission_rate])
            ->value('total');

        $upcoming = $mine()->blocking()->where('starts_at', '>=', now()->startOfDay())
            ->with('client', 'service', 'barber.user')->orderBy('starts_at')->limit(10)->get();
        // Citas que ya pasaron y siguen "confirmadas": hay que marcarlas atendida / no asistió.
        $toClose = $mine()->blocking()->where('starts_at', '<', now()->startOfDay())
            ->with('client', 'service', 'barber.user')->orderByDesc('starts_at')->limit(10)->get();

        return [
            'barber' => BarberResource::make($barber)->resolve(),
            'stats' => [
                'today_appointments' => $mine()->whereDate('starts_at', today())->blocking()->count(),
                'today_cuts' => $completed()->whereDate('starts_at', today())->count(),
                'earnings_today' => $sumSince(today()),
                'earnings_week' => $sumSince(today()->startOfWeek(Carbon::MONDAY)),
                'earnings_month' => $sumSince(today()->startOfMonth()),
                'earnings_total' => $sumSince(null),
                'cuts_total' => $completed()->count(),
                'no_show_total' => $mine()->where('status', AppointmentStatus::NoShow)->count(),
            ],
            'daily' => $daily->values(),
            // Gráfica de rendimiento: solo sus propias citas.
            'performance' => $this->series->build($barber->id),
            'commission_rate' => $barber->commission_rate,
            'pendingPayout' => $this->payouts->pendingSummary($barber),
            'upcoming' => AppointmentResource::collection($upcoming)->resolve(),
            'toClose' => AppointmentResource::collection($toClose)->resolve(),
            'clients' => ClientInsights::for($barber, $upcoming->concat($toClose)->pluck('client_id')),
        ];
    }

    /**
     * "Mis ganancias": resumen del mes, del año, lo pendiente y los pagos recibidos.
     *
     * @return array<string, mixed>
     */
    public function earnings(Barber $barber, Carbon $month): array
    {
        $pending = $this->payouts->pendingQuery($barber)->with('service:id,name', 'client:id,name')->orderByDesc('starts_at')->limit(50)->get();

        return [
            'month' => $month->format('Y-m'),
            'commission_rate' => $barber->commission_rate,
            'summary' => $this->payouts->earnings($barber, $month->copy(), $month->copy()->endOfMonth()),
            'year' => $this->payouts->earnings($barber, today()->startOfYear(), today()->endOfDay()),
            'pending' => $this->payouts->pendingSummary($barber),
            'pendingItems' => $pending->map(fn ($a) => [
                'id' => $a->id,
                'date' => $a->starts_at->toIso8601String(),
                'service' => $a->service?->name,
                'client' => $a->client?->name,
                'price' => $a->price,
                'share' => $a->barber_share ?? $barber->shareOf($a->price),
            ]),
            'payouts' => $barber->payouts()->with('creator')->limit(24)->get()->map(fn ($p) => $p->setRelation('barber', null)->toRow()),
        ];
    }
}
