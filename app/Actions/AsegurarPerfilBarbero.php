<?php

namespace App\Actions;

use App\Models\Barbero;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

/**
 * Garantiza que un usuario con rol barbero tenga su ficha en `barbers`.
 *
 * Pasa cuando el rol se cambia directamente en la base de datos (o el usuario
 * se creó por fuera del panel). La ficha se crea INACTIVA, con horario por
 * defecto: el barbero ya puede entrar a su agenda y perfil, pero no recibe
 * reservas ni aparece en la vitrina hasta que el admin lo active.
 */
class AsegurarPerfilBarbero
{
    /** Lunes a sábado 9-19 con almuerzo 13-14. */
    public static function defaultSchedule(): array
    {
        return collect(range(1, 6))->map(fn ($d) => [
            'dia_semana' => $d, 'hora_inicio' => '09:00', 'hora_fin' => '19:00',
            'breaks' => [['hora_inicio' => '13:00', 'hora_fin' => '14:00']],
        ])->all();
    }

    public function __construct(private SincronizarHorarioBarbero $schedule) {}

    public function handle(Usuario $user): ?Barbero
    {
        if (! $user->isBarber()) {
            return null;
        }

        if ($user->barber) {
            return $user->barber;
        }

        $barber = DB::transaction(function () use ($user) {
            $barber = $user->barber()->firstOrCreate([], ['activo' => false]);
            if ($barber->wasRecentlyCreated) {
                $this->schedule->handle($barber, self::defaultSchedule());
            }

            return $barber;
        });

        $user->setRelation('barber', $barber);

        return $barber;
    }
}
