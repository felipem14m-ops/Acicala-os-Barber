<?php

namespace App\Actions;

use App\Enums\RolUsuario;
use App\Http\Controllers\Admin\BarberoController;
use App\Http\Requests\BarberoRequest;
use App\Models\Barbero;
use App\Models\Usuario;
use App\Services\AlmacenImagenes;
use Illuminate\Support\Facades\DB;

/** Crear o actualizar un barbero (cuenta + ficha + servicios) desde el administrador (web y API). */
class GuardarBarbero
{
    private const PROFILE_FIELDS = ['bio', 'specialty', 'anios_experiencia', 'instagram', 'activo', 'porcentaje_comision'];

    public function __construct(private SincronizarHorarioBarbero $schedule, private AlmacenImagenes $images) {}

    public function create(BarberoRequest $request): Barbero
    {
        return DB::transaction(function () use ($request) {
            $user = Usuario::create([
                ...$request->safe()->only('name', 'email', 'phone', 'password'),
                'role' => RolUsuario::Barber,
            ]);
            $barber = $user->barber()->create([
                ...$request->safe()->only(self::PROFILE_FIELDS),
                'ruta_foto' => $request->hasFile('photo') ? $this->images->store($request->file('photo'), 'barbers') : null,
            ]);
            $barber->services()->sync($request->validated('service_ids', []));

            // Horario inicial: lunes a sábado 9-19 con almuerzo; el barbero lo ajusta luego.
            $this->schedule->handle($barber, AsegurarPerfilBarbero::defaultSchedule());

            return $barber;
        });
    }

    public function update(BarberoRequest $request, Barbero $barber): Barbero
    {
        return DB::transaction(function () use ($request, $barber) {
            $userData = $request->safe()->only('name', 'email', 'phone');
            if ($request->filled('password')) {
                $userData['password'] = $request->validated('password');
            }
            $barber->user->update($userData);
            $barber->update([...$request->safe()->only(self::PROFILE_FIELDS), ...BarberoController::photoChange($request, $barber, $this->images)]);
            $barber->services()->sync($request->validated('service_ids', []));

            return $barber;
        });
    }
}
