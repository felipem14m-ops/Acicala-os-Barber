<?php

namespace App\Services;

use App\Enums\EstadoCita;
use App\Models\Barbero;
use App\Models\Cita;
use App\Models\PagoBarbero;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pagos a barberos. Lo pendiente por pagar = citas ATENDIDAS que aún no están en ningún pago.
 * Al registrar un pago se "amarran" esas citas (pago_barbero_id) para que no se paguen dos veces.
 */
class PagoBarberoService
{
    /** Citas atendidas del barbero que aún no se le han pagado (hasta una fecha opcional). */
    public function pendingQuery(Barbero $barber, ?Carbon $until = null): Builder
    {
        return Cita::query()
            ->where('barbero_id', $barber->id)
            ->where('status', EstadoCita::Completed)
            ->whereNull('pago_barbero_id')
            ->when($until, fn ($q) => $q->where('inicia_en', '<=', $until->copy()->endOfDay()));
    }

    /** Resumen de lo pendiente: citas, total cobrado, parte del barbero y de la barbería. */
    public function pendingSummary(Barbero $barber, ?Carbon $until = null): array
    {
        $rows = $this->pendingQuery($barber, $until)->get(['id', 'inicia_en', 'price', 'parte_barbero']);
        $barberAmount = (int) $rows->sum(fn ($a) => $a->parte_barbero ?? $barber->shareOf($a->price));
        $gross = (int) $rows->sum('price');

        return [
            'count' => $rows->count(),
            'gross' => $gross,
            'monto_barbero' => $barberAmount,
            'monto_barberia' => $gross - $barberAmount,
            'oldest' => $rows->min('inicia_en')?->toDateString(),
            'newest' => $rows->max('inicia_en')?->toDateString(),
        ];
    }

    public function pay(Barbero $barber, Carbon $until, array $data, Usuario $by): PagoBarbero
    {
        return DB::transaction(function () use ($barber, $until, $data, $by) {
            $appointments = $this->pendingQuery($barber, $until)->lockForUpdate()->get();

            if ($appointments->isEmpty()) {
                throw ValidationException::withMessages(['until' => 'No hay cortes pendientes por pagar hasta esa fecha.']);
            }

            // Citas viejas sin parte calculada: se congela con el % actual.
            foreach ($appointments->whereNull('parte_barbero') as $a) {
                $a->update(['parte_barbero' => $barber->shareOf($a->price)]);
            }

            $gross = (int) $appointments->sum('price');
            $barberAmount = (int) $appointments->sum('parte_barbero');

            $payout = PagoBarbero::create([
                'barbero_id' => $barber->id,
                'periodo_desde' => $appointments->min('inicia_en')->toDateString(),
                'periodo_hasta' => $appointments->max('inicia_en')->toDateString(),
                'total_citas' => $appointments->count(),
                'gross' => $gross,
                'monto_barbero' => $barberAmount,
                'monto_barberia' => $gross - $barberAmount,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'pagado_en' => now(),
                'creado_por' => $by->id,
            ]);

            Cita::query()->whereKey($appointments->modelKeys())->update(['pago_barbero_id' => $payout->id]);

            return $payout;
        });
    }

    /** Anular un pago: sus citas vuelven a quedar pendientes. */
    public function void(PagoBarbero $payout): void
    {
        DB::transaction(function () use ($payout) {
            $payout->appointments()->update(['pago_barbero_id' => null]);
            $payout->delete();
        });
    }

    /** Cambia el % del barbero; los cortes atendidos aún sin pagar se recalculan con el nuevo %. */
    public function changeCommission(Barbero $barber, int $rate): void
    {
        $barber->update(['porcentaje_comision' => $rate]);

        $this->pendingQuery($barber)->get()->each(
            fn ($a) => $a->update(['parte_barbero' => $barber->shareOf($a->price)])
        );
    }

    /** Lo ganado (barbero / barbería) en un período, por fecha de la cita. */
    public function earnings(?Barbero $barber, Carbon $from, Carbon $to): array
    {
        $rows = Cita::query()
            ->with('barber:id,porcentaje_comision')
            ->where('status', EstadoCita::Completed)
            ->whereBetween('inicia_en', [$from, $to])
            ->when($barber, fn ($q) => $q->where('barbero_id', $barber->id))
            ->get(['id', 'barbero_id', 'price', 'parte_barbero', 'pago_barbero_id']);

        $share = fn ($a) => $a->parte_barbero ?? $a->barber->shareOf($a->price);
        $gross = (int) $rows->sum('price');
        $barberAmount = (int) $rows->sum($share);

        return [
            'cuts' => $rows->count(),
            'gross' => $gross,
            'monto_barbero' => $barberAmount,
            'monto_barberia' => $gross - $barberAmount,
            'paid' => (int) $rows->whereNotNull('pago_barbero_id')->sum($share),
            'pending' => (int) $rows->whereNull('pago_barbero_id')->sum($share),
        ];
    }
}
