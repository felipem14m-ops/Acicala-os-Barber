<?php

namespace App\Actions;

use App\Models\Barber;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Garantiza que un usuario con rol barbero tenga su ficha en `barbers`.
 *
 * Pasa cuando el rol se cambia directamente en la base de datos (o el usuario
 * se creó por fuera del panel). La ficha se crea INACTIVA, con horario por
 * defecto: el barbero ya puede entrar a su agenda y perfil, pero no recibe
 * reservas ni aparece en la vitrina hasta que el admin lo active.
 */
class EnsureBarberProfile
{
    /** Lunes a sábado 9-19 con almuerzo 13-14. */
    public static function defaultSchedule(): array
    {
        return collect(range(1, 6))->map(fn ($d) => [
            'day_of_week' => $d, 'start_time' => '09:00', 'end_time' => '19:00',
            'breaks' => [['start_time' => '13:00', 'end_time' => '14:00']],
        ])->all();
    }

    public function __construct(private SyncBarberSchedule $schedule) {}

    public function handle(User $user): ?Barber
    {
        if (! $user->isBarber()) {
            return null;
        }

        if ($user->barber) {
            return $user->barber;
        }

        $barber = DB::transaction(function () use ($user) {
            $barber = $user->barber()->firstOrCreate([], ['is_active' => false]);
            if ($barber->wasRecentlyCreated) {
                $this->schedule->handle($barber, self::defaultSchedule());
            }

            return $barber;
        });

        $user->setRelation('barber', $barber);

        return $barber;
    }
}
