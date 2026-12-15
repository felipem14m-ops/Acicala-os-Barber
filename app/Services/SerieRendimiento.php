<?php

namespace App\Services;

use App\Enums\EstadoCita;
use App\Models\Cita;

/**
 * Series para las gráficas de rendimiento de los paneles.
 * - Admin: toda la barbería (ingresos, parte de la barbería, parte de barberos, cortes).
 * - Barbero: solo sus citas.
 * Dos rangos: últimos 30 días (por día) y últimos 12 meses (por mes).
 */
class SerieRendimiento
{
    public function build(?int $barberId = null): array
    {
        $since = today()->subMonths(11)->startOfMonth();

        $rows = Cita::query()
            ->with('barber:id,porcentaje_comision')
            ->where('inicia_en', '>=', $since)
            ->where('inicia_en', '<=', now()->endOfDay())
            ->whereIn('status', [EstadoCita::Completed, EstadoCita::NoShow, EstadoCita::Cancelled])
            ->when($barberId, fn ($q) => $q->where('barbero_id', $barberId))
            ->get(['id', 'barbero_id', 'inicia_en', 'status', 'price', 'parte_barbero']);

        $bucket = function (string $key) {
            return ['key' => $key, 'income' => 0, 'shop' => 0, 'barbers' => 0, 'cuts' => 0, 'no_show' => 0, 'cancelled' => 0];
        };

        $days = [];
        for ($d = today()->subDays(29); $d->lte(today()); $d->addDay()) {
            $days[$d->toDateString()] = $bucket($d->toDateString()) + ['label' => $d->format('d/m'), 'long' => ucfirst($d->locale('es')->isoFormat('ddd D MMM'))];
        }
        $months = [];
        for ($m = $since->copy(); $m->lte(today()); $m->addMonth()) {
            $months[$m->format('Y-m')] = $bucket($m->format('Y-m')) + ['label' => ucfirst($m->locale('es')->isoFormat('MMM')), 'long' => ucfirst($m->locale('es')->isoFormat('MMMM YYYY'))];
        }

        $add = function (array &$t, Cita $a): void {
            if ($a->status === EstadoCita::Completed) {
                $share = $a->parte_barbero ?? $a->barber->shareOf($a->price);
                $t['income'] += $a->price;
                $t['barbers'] += $share;
                $t['shop'] += $a->price - $share;
                $t['cuts']++;
            } elseif ($a->status === EstadoCita::NoShow) {
                $t['no_show']++;
            } else {
                $t['cancelled']++;
            }
        };

        foreach ($rows as $a) {
            $day = $a->inicia_en->toDateString();
            if (isset($days[$day])) {
                $add($days[$day], $a);
            }
            $month = $a->inicia_en->format('Y-m');
            if (isset($months[$month])) {
                $add($months[$month], $a);
            }
        }

        $totals = fn (array $points) => [
            'income' => array_sum(array_column($points, 'income')),
            'shop' => array_sum(array_column($points, 'shop')),
            'barbers' => array_sum(array_column($points, 'barbers')),
            'cuts' => array_sum(array_column($points, 'cuts')),
        ];

        // Comparación con el período anterior de 30 días (tendencia).
        $prev = Cita::query()
            ->where('status', EstadoCita::Completed)
            ->whereBetween('inicia_en', [today()->subDays(59)->startOfDay(), today()->subDays(30)->endOfDay()])
            ->when($barberId, fn ($q) => $q->where('barbero_id', $barberId))
            ->with('barber:id,porcentaje_comision')
            ->get(['barbero_id', 'price', 'parte_barbero']);

        return [
            'days' => array_values($days),
            'months' => array_values($months),
            'totals' => ['days' => $totals($days), 'months' => $totals($months)],
            'previous' => [
                'income' => (int) $prev->sum('price'),
                // Igual que en la serie: si no hay parte congelada se usa el % actual del barbero.
                'barbers' => (int) $prev->sum(fn ($a) => $a->parte_barbero ?? $a->barber->shareOf($a->price)),
                'cuts' => $prev->count(),
            ],
        ];
    }
}
