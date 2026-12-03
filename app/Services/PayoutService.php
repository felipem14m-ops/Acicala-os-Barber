<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BarberPayout;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pagos a barberos. Lo pendiente por pagar = citas ATENDIDAS que aún no están en ningún pago.
 * Al registrar un pago se "amarran" esas citas (payout_id) para que no se paguen dos veces.
 */
class PayoutService
{
    /** Citas atendidas del barbero que aún no se le han pagado (hasta una fecha opcional). */
    public function pendingQuery(Barber $barber, ?Carbon $until = null): Builder
    {
        return Appointment::query()
            ->where('barber_id', $barber->id)
            ->where('status', AppointmentStatus::Completed)
            ->whereNull('payout_id')
            ->when($until, fn ($q) => $q->where('starts_at', '<=', $until->copy()->endOfDay()));
    }

    /** Resumen de lo pendiente: citas, total cobrado, parte del barbero y de la barbería. */
    public function pendingSummary(Barber $barber, ?Carbon $until = null): array
    {
        $rows = $this->pendingQuery($barber, $until)->get(['id', 'starts_at', 'price', 'barber_share']);
        $barberAmount = (int) $rows->sum(fn ($a) => $a->barber_share ?? $barber->shareOf($a->price));
        $gross = (int) $rows->sum('price');

        return [
            'count' => $rows->count(),
            'gross' => $gross,
            'barber_amount' => $barberAmount,
            'shop_amount' => $gross - $barberAmount,
            'oldest' => $rows->min('starts_at')?->toDateString(),
            'newest' => $rows->max('starts_at')?->toDateString(),
        ];
    }

    public function pay(Barber $barber, Carbon $until, array $data, User $by): BarberPayout
    {
        return DB::transaction(function () use ($barber, $until, $data, $by) {
            $appointments = $this->pendingQuery($barber, $until)->lockForUpdate()->get();

            if ($appointments->isEmpty()) {
                throw ValidationException::withMessages(['until' => 'No hay cortes pendientes por pagar hasta esa fecha.']);
            }

            // Citas viejas sin parte calculada: se congela con el % actual.
            foreach ($appointments->whereNull('barber_share') as $a) {
                $a->update(['barber_share' => $barber->shareOf($a->price)]);
            }

            $gross = (int) $appointments->sum('price');
            $barberAmount = (int) $appointments->sum('barber_share');

            $payout = BarberPayout::create([
                'barber_id' => $barber->id,
                'period_from' => $appointments->min('starts_at')->toDateString(),
                'period_to' => $appointments->max('starts_at')->toDateString(),
                'appointments_count' => $appointments->count(),
                'gross' => $gross,
                'barber_amount' => $barberAmount,
                'shop_amount' => $gross - $barberAmount,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'paid_at' => now(),
                'created_by' => $by->id,
            ]);

            Appointment::query()->whereKey($appointments->modelKeys())->update(['payout_id' => $payout->id]);

            return $payout;
        });
    }

    /** Anular un pago: sus citas vuelven a quedar pendientes. */
    public function void(BarberPayout $payout): void
    {
        DB::transaction(function () use ($payout) {
            $payout->appointments()->update(['payout_id' => null]);
            $payout->delete();
        });
    }

    /** Cambia el % del barbero; los cortes atendidos aún sin pagar se recalculan con el nuevo %. */
    public function changeCommission(Barber $barber, int $rate): void
    {
        $barber->update(['commission_rate' => $rate]);

        $this->pendingQuery($barber)->get()->each(
            fn ($a) => $a->update(['barber_share' => $barber->shareOf($a->price)])
        );
    }

    /** Lo ganado (barbero / barbería) en un período, por fecha de la cita. */
    public function earnings(?Barber $barber, Carbon $from, Carbon $to): array
    {
        $rows = Appointment::query()
            ->with('barber:id,commission_rate')
            ->where('status', AppointmentStatus::Completed)
            ->whereBetween('starts_at', [$from, $to])
            ->when($barber, fn ($q) => $q->where('barber_id', $barber->id))
            ->get(['id', 'barber_id', 'price', 'barber_share', 'payout_id']);

        $share = fn ($a) => $a->barber_share ?? $a->barber->shareOf($a->price);
        $gross = (int) $rows->sum('price');
        $barberAmount = (int) $rows->sum($share);

        return [
            'cuts' => $rows->count(),
            'gross' => $gross,
            'barber_amount' => $barberAmount,
            'shop_amount' => $gross - $barberAmount,
            'paid' => (int) $rows->whereNotNull('payout_id')->sum($share),
            'pending' => (int) $rows->whereNull('payout_id')->sum($share),
        ];
    }
}
