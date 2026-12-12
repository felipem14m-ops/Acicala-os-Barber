<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\MovementReason;
use App\Enums\MovementType;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\InventoryMovement;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Reportes de la barbería. Toda la lógica vive aquí para que la pantalla,
 * el PDF y el Excel muestren exactamente los mismos números.
 *
 * Criterios:
 * - Ingresos = suma del precio (congelado al reservar) de las citas ATENDIDAS.
 * - El período se filtra por la fecha/hora de la cita (starts_at).
 * - Tasa de cancelación / no-show = sobre el total de citas del período.
 */
class ReportService
{
    private const WEEKDAYS = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

    /**
     * @param  array{from: Carbon, to: Carbon, barber_id: ?int}  $filters
     */
    public function build(array $filters): array
    {
        /** @var Carbon $from */
        $from = $filters['from'];
        /** @var Carbon $to */
        $to = $filters['to'];
        $barberId = $filters['barber_id'] ?? null;

        $appointments = Appointment::query()
            ->with('barber.user', 'service', 'client', 'review')
            ->whereBetween('starts_at', [$from, $to])
            ->when($barberId, fn ($q) => $q->where('barber_id', $barberId))
            ->get();

        $completed = $appointments->where('status', AppointmentStatus::Completed);

        return [
            'summary' => $this->summary($appointments, $completed, $from, $to),
            'income_series' => $this->incomeSeries($completed, $from, $to),
            'by_status' => $this->byStatus($appointments),
            'by_barber' => $this->byBarber($appointments, $from, $to, $barberId),
            'top_services' => $this->topServices($completed),
            'frequent_clients' => $this->frequentClients($appointments),
            'by_weekday' => $this->byWeekday($completed),
            'by_hour' => $this->byHour($completed),
            'ratings' => $this->ratings($appointments),
            'products' => $this->products($from, $to, $barberId),
        ];
    }

    /**
     * Ventas de productos y movimientos de inventario del período.
     * Con barbero seleccionado solo se cuentan las ventas que él registró.
     *
     * @return array{summary: array<string, int>, top_products: array<int, array<string, mixed>>, by_seller: array<int, array<string, mixed>>, movements: array<int, array<string, mixed>>}
     */
    private function products(Carbon $from, Carbon $to, ?int $barberId): array
    {
        $sellerUserId = $barberId ? Barber::whereKey($barberId)->value('user_id') : null;

        $movements = InventoryMovement::query()
            ->with('user:id,name')
            ->whereBetween('created_at', [$from, $to])
            ->when($barberId, fn ($q) => $q->where('reason', MovementReason::Sale)->where('user_id', $sellerUserId))
            ->orderBy('created_at')
            ->get();

        $sales = $movements->where('reason', MovementReason::Sale);
        $total = fn (InventoryMovement $m) => $m->quantity * (int) $m->unit_price;

        return [
            'summary' => [
                'sales' => $sales->count(),
                'units_sold' => (int) $sales->sum('quantity'),
                'revenue' => (int) $sales->sum($total),
                'units_in' => (int) $movements->where('type', MovementType::In)->sum('quantity'),
            ],
            'top_products' => $sales->groupBy('product_code')
                ->map(fn (Collection $rows) => [
                    'code' => $rows->first()->product_code,
                    'product' => $rows->first()->product_name ?? '—',
                    'units' => (int) $rows->sum('quantity'),
                    'revenue' => (int) $rows->sum($total),
                ])
                ->sortByDesc('revenue')->values()->all(),
            'by_seller' => $sales->groupBy('user_id')
                ->map(fn (Collection $rows) => [
                    'seller' => $rows->first()->user?->name ?? '—',
                    'sales' => $rows->count(),
                    'units' => (int) $rows->sum('quantity'),
                    'revenue' => (int) $rows->sum($total),
                ])
                ->sortByDesc('revenue')->values()->all(),
            'movements' => $movements->map(fn (InventoryMovement $m) => [
                'date' => $m->created_at->format('d/m/Y g:i a'),
                'code' => $m->product_code,
                'product' => $m->product_name ?? '—',
                'type' => $m->type->value,
                'type_label' => $m->type->label(),
                'reason' => $m->reason->label(),
                'quantity' => $m->quantity,
                'unit_price' => $m->unit_price,
                'total' => $m->unit_price ? $total($m) : null,
                'stock_after' => $m->stock_after,
                'user' => $m->user?->name,
            ])->values()->all(),
        ];
    }

    private function summary(Collection $all, Collection $completed, Carbon $from, Carbon $to): array
    {
        $total = $all->count();
        $income = (int) $completed->sum('price');
        $barberEarnings = (int) $completed->sum(fn ($a) => $this->share($a));
        $cancelled = $all->where('status', AppointmentStatus::Cancelled)->count();
        $noShow = $all->where('status', AppointmentStatus::NoShow)->count();
        $reviews = $all->pluck('review')->filter();

        return [
            'income' => $income,
            'barber_earnings' => $barberEarnings,
            'shop_earnings' => $income - $barberEarnings,
            'appointments' => $total,
            'completed' => $completed->count(),
            'cancelled' => $cancelled,
            'no_show' => $noShow,
            'avg_ticket' => $completed->count() ? (int) round($income / $completed->count()) : 0,
            'cancellation_rate' => $this->percent($cancelled, $total),
            'no_show_rate' => $this->percent($noShow, $total),
            'unique_clients' => $completed->pluck('client_id')->unique()->count(),
            'new_clients' => User::query()->where('role', 'client')->whereBetween('created_at', [$from, $to])->count(),
            'rating' => $reviews->count() ? round($reviews->avg('rating'), 1) : null,
            'reviews' => $reviews->count(),
            'lost_income' => (int) $all->where('status', AppointmentStatus::NoShow)->sum('price'),
        ];
    }

    /** Ingresos y cortes agrupados por día, semana o mes según el largo del período. */
    private function incomeSeries(Collection $completed, Carbon $from, Carbon $to): array
    {
        $days = $from->diffInDays($to) + 1;
        $group = $days <= 31 ? 'day' : ($days <= 182 ? 'week' : 'month');

        $keyOf = fn (Carbon $d) => match ($group) {
            'day' => $d->toDateString(),
            'week' => $d->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
            'month' => $d->format('Y-m'),
        };
        $labelOf = fn (Carbon $d) => match ($group) {
            'day' => $d->format('d/m'),
            'week' => 'Sem. '.$d->copy()->startOfWeek(Carbon::MONDAY)->format('d/m'),
            'month' => ucfirst($d->locale('es')->translatedFormat('M Y')),
        };

        // Todos los períodos, también los que no tuvieron ingresos.
        $buckets = [];
        $cursor = $from->copy()->startOfDay();
        while ($cursor->lte($to)) {
            $buckets[$keyOf($cursor)] ??= ['label' => $labelOf($cursor), 'income' => 0, 'cuts' => 0];
            $cursor->addDay();
        }

        foreach ($completed as $a) {
            $key = $keyOf($a->starts_at);
            if (isset($buckets[$key])) {
                $buckets[$key]['income'] += $a->price;
                $buckets[$key]['cuts']++;
            }
        }

        return ['group' => $group, 'points' => array_values($buckets)];
    }

    private function byStatus(Collection $all): array
    {
        $total = $all->count();

        return collect(AppointmentStatus::cases())->map(fn (AppointmentStatus $s) => [
            'status' => $s->value,
            'label' => $s->label(),
            'count' => $count = $all->where('status', $s)->count(),
            'percent' => $this->percent($count, $total),
            'amount' => (int) $all->where('status', $s)->sum('price'),
        ])->values()->all();
    }

    private function byBarber(Collection $all, Carbon $from, Carbon $to, ?int $barberId): array
    {
        $barbers = Barber::query()->with('user', 'schedules.breaks', 'blockedDays')
            ->when($barberId, fn ($q) => $q->whereKey($barberId))
            ->get();

        return $barbers->map(function (Barber $barber) use ($all, $from, $to) {
            $mine = $all->where('barber_id', $barber->id);
            $done = $mine->where('status', AppointmentStatus::Completed);
            $reviews = $mine->pluck('review')->filter();
            $available = $this->availableMinutes($barber, $from, $to);
            $booked = $mine->whereIn('status', [AppointmentStatus::Completed, AppointmentStatus::Confirmed, AppointmentStatus::Pending])
                ->sum(fn ($a) => $a->starts_at->diffInMinutes($a->ends_at));

            $earnings = (int) $done->sum(fn ($a) => $this->share($a));

            return [
                'barber' => $barber->user->name,
                'active' => $barber->is_active,
                'commission_rate' => $barber->commission_rate,
                'barber_earnings' => $earnings,
                'shop_earnings' => (int) $done->sum('price') - $earnings,
                'appointments' => $mine->count(),
                'cuts' => $done->count(),
                'income' => (int) $done->sum('price'),
                'avg_ticket' => $done->count() ? (int) round($done->sum('price') / $done->count()) : 0,
                'cancelled' => $mine->where('status', AppointmentStatus::Cancelled)->count(),
                'no_show' => $mine->where('status', AppointmentStatus::NoShow)->count(),
                'rating' => $reviews->count() ? round($reviews->avg('rating'), 1) : null,
                'reviews' => $reviews->count(),
                'booked_hours' => round($booked / 60, 1),
                'available_hours' => round($available / 60, 1),
                'occupancy' => $this->percent($booked, $available),
            ];
        })
            ->filter(fn ($row) => $row['active'] || $row['appointments'] > 0)
            ->sortByDesc('income')->values()->all();
    }

    /** Minutos laborables del barbero en el período (horario - descansos - días bloqueados). */
    public function availableMinutes(Barber $barber, Carbon $from, Carbon $to): int
    {
        $blocked = $barber->blockedDays->map(fn ($d) => $d->date->toDateString())->all();
        $minutes = 0;

        for ($day = $from->copy()->startOfDay(); $day->lte($to); $day->addDay()) {
            if (in_array($day->toDateString(), $blocked, true)) {
                continue;
            }
            $schedule = $barber->schedules->firstWhere('day_of_week', $day->dayOfWeek);
            if (! $schedule) {
                continue;
            }
            $dayMinutes = Carbon::parse($schedule->start_time)->diffInMinutes(Carbon::parse($schedule->end_time));
            foreach ($schedule->breaks as $break) {
                $dayMinutes -= Carbon::parse($break->start_time)->diffInMinutes(Carbon::parse($break->end_time));
            }
            $minutes += max(0, $dayMinutes);
        }

        return (int) $minutes;
    }

    private function topServices(Collection $completed): array
    {
        $total = $completed->count();

        return $completed->groupBy('service_id')->map(fn (Collection $items) => [
            'service' => $items->first()->service?->name ?? 'Servicio eliminado',
            'count' => $items->count(),
            'income' => (int) $items->sum('price'),
            'share' => $this->percent($items->count(), $total),
        ])->sortByDesc('count')->values()->all();
    }

    private function frequentClients(Collection $all): array
    {
        return $all->groupBy('client_id')->map(function (Collection $items) {
            $done = $items->where('status', AppointmentStatus::Completed);
            $client = $items->first()->client;

            return [
                'name' => $client?->name ?? 'Cliente eliminado',
                'email' => $client?->email,
                'phone' => $client?->phone,
                'visits' => $done->count(),
                'spent' => (int) $done->sum('price'),
                'no_show' => $items->where('status', AppointmentStatus::NoShow)->count(),
                'cancelled' => $items->where('status', AppointmentStatus::Cancelled)->count(),
                'last_visit' => $done->max('starts_at')?->toDateString(),
            ];
        })
            ->filter(fn ($c) => $c['visits'] > 0 || $c['no_show'] > 0)
            ->sortBy([['visits', 'desc'], ['spent', 'desc']])
            ->take(20)->values()->all();
    }

    private function byWeekday(Collection $completed): array
    {
        $counts = $completed->countBy(fn ($a) => $a->starts_at->dayOfWeek);

        // Lunes primero, domingo al final.
        return collect([1, 2, 3, 4, 5, 6, 0])->map(fn ($d) => [
            'label' => self::WEEKDAYS[$d],
            'count' => $counts->get($d, 0),
        ])->all();
    }

    private function byHour(Collection $completed): array
    {
        $counts = $completed->countBy(fn ($a) => (int) $a->starts_at->format('G'));
        if ($counts->isEmpty()) {
            return [];
        }
        $min = min(8, $counts->keys()->min());
        $max = max(19, $counts->keys()->max());

        return collect(range($min, $max))->map(fn ($h) => [
            'label' => Carbon::createFromTime($h)->format('g a'),
            'count' => $counts->get($h, 0),
        ])->all();
    }

    private function ratings(Collection $all): array
    {
        $reviews = $all->pluck('review')->filter();
        $distribution = collect([5, 4, 3, 2, 1])->map(fn ($n) => [
            'stars' => $n,
            'count' => $c = $reviews->where('rating', $n)->count(),
            'percent' => $this->percent($c, $reviews->count()),
        ])->all();

        return [
            'average' => $reviews->count() ? round($reviews->avg('rating'), 1) : null,
            'count' => $reviews->count(),
            'distribution' => $distribution,
        ];
    }

    /** Parte del barbero en una cita atendida (congelada o, si no existe, con su % actual). */
    private function share(Appointment $a): int
    {
        return $a->barber_share ?? $a->barber->shareOf($a->price);
    }

    private function percent(int|float $part, int|float $total): float
    {
        return $total > 0 ? round($part / $total * 100, 1) : 0.0;
    }
}
