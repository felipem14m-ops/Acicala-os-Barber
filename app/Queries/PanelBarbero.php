<?php

namespace App\Queries;

use App\Enums\EstadoCita;
use App\Http\Resources\BarberoResource;
use App\Http\Resources\CitaResource;
use App\Models\Barbero;
use App\Models\Cita;
use App\Services\PagoBarberoService;
use App\Services\SerieRendimiento;
use Illuminate\Support\Carbon;

/**
 * Datos del inicio del barbero (web y API): próximas citas, cortes por día,
 * ganancias y su tarjeta de perfil.
 */
class PanelBarbero
{
    private const DAYS = 14;

    public function __construct(private SerieRendimiento $series, private PagoBarberoService $payouts) {}

    /** @return array<string, mixed> */
    public function build(Barbero $barber): array
    {
        $barber->loadMissing('user')->loadAvg('reviews', 'rating')->loadCount('reviews');
        $mine = fn () => Cita::query()->where('barbero_id', $barber->id);
        $completed = fn () => $mine()->where('status', EstadoCita::Completed);

        // Cortes y ganancias por día (últimos 14 días, incluidos los días sin cortes).
        $from = today()->subDays(self::DAYS - 1);
        $perDay = $completed()
            ->where('inicia_en', '>=', $from)
            ->get(['inicia_en', 'price', 'parte_barbero'])
            ->groupBy(fn ($a) => $a->inicia_en->toDateString());

        $daily = collect(range(0, self::DAYS - 1))->map(function ($i) use ($from, $perDay, $barber) {
            $date = $from->copy()->addDays($i)->toDateString();
            $items = $perDay->get($date, collect());

            // Si la cita aún no tiene su parte congelada, se calcula con el % actual (igual que en Ganancias y Pagos).
            return ['date' => $date, 'cuts' => $items->count(), 'earnings' => (int) $items->sum(fn ($a) => $a->parte_barbero ?? $barber->shareOf($a->price))];
        });

        // Ganancias = SU parte (comisión) de los cortes atendidos.
        $shareSql = 'COALESCE(parte_barbero, ROUND(price * ? / 100))';
        $sumSince = fn (?Carbon $since) => (int) $completed()
            ->when($since, fn ($q) => $q->where('inicia_en', '>=', $since))
            ->selectRaw("SUM({$shareSql}) as total", [$barber->porcentaje_comision])
            ->value('total');

        $upcoming = $mine()->blocking()->where('inicia_en', '>=', now()->startOfDay())
            ->with('client', 'service', 'barber.user')->orderBy('inicia_en')->limit(10)->get();
        // Citas que ya pasaron y siguen "confirmadas": hay que marcarlas atendida / no asistió.
        $toClose = $mine()->blocking()->where('inicia_en', '<', now()->startOfDay())
            ->with('client', 'service', 'barber.user')->orderByDesc('inicia_en')->limit(10)->get();

        return [
            'barber' => BarberoResource::make($barber)->resolve(),
            'stats' => [
                'today_appointments' => $mine()->whereDate('inicia_en', today())->blocking()->count(),
                'today_cuts' => $completed()->whereDate('inicia_en', today())->count(),
                'earnings_today' => $sumSince(today()),
                'earnings_week' => $sumSince(today()->startOfWeek(Carbon::MONDAY)),
                'earnings_month' => $sumSince(today()->startOfMonth()),
                'earnings_total' => $sumSince(null),
                'cuts_total' => $completed()->count(),
                'no_show_total' => $mine()->where('status', EstadoCita::NoShow)->count(),
            ],
            'daily' => $daily->values(),
            // Gráfica de rendimiento: solo sus propias citas.
            'performance' => $this->series->build($barber->id),
            'porcentaje_comision' => $barber->porcentaje_comision,
            'pendingPayout' => $this->payouts->pendingSummary($barber),
            'upcoming' => CitaResource::collection($upcoming)->resolve(),
            'toClose' => CitaResource::collection($toClose)->resolve(),
            'clients' => ResumenCliente::for($barber, $upcoming->concat($toClose)->pluck('cliente_id')),
        ];
    }

    /**
     * "Mis ganancias": resumen del mes, del año, lo pendiente y los pagos recibidos.
     *
     * @return array<string, mixed>
     */
    public function earnings(Barbero $barber, Carbon $month): array
    {
        $pending = $this->payouts->pendingQuery($barber)->with('service:id,name', 'client:id,name')->orderByDesc('inicia_en')->limit(50)->get();

        return [
            'month' => $month->format('Y-m'),
            'porcentaje_comision' => $barber->porcentaje_comision,
            'summary' => $this->payouts->earnings($barber, $month->copy(), $month->copy()->endOfMonth()),
            'year' => $this->payouts->earnings($barber, today()->startOfYear(), today()->endOfDay()),
            'pending' => $this->payouts->pendingSummary($barber),
            'pendingItems' => $pending->map(fn ($a) => [
                'id' => $a->id,
                'date' => $a->inicia_en->toIso8601String(),
                'service' => $a->service?->name,
                'client' => $a->client?->name,
                'price' => $a->price,
                'share' => $a->parte_barbero ?? $barber->shareOf($a->price),
            ]),
            'payouts' => $barber->payouts()->with('creator')->limit(24)->get()->map(fn ($p) => $p->setRelation('barber', null)->toRow()),
        ];
    }
}
