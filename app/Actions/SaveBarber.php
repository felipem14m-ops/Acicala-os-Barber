<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Http\Controllers\Admin\BarberController;
use App\Http\Requests\BarberRequest;
use App\Models\Barber;
use App\Models\User;
use App\Services\ImageStorage;
use Illuminate\Support\Facades\DB;

/** Crear o actualizar un barbero (cuenta + ficha + servicios) desde el administrador (web y API). */
class SaveBarber
{
    private const PROFILE_FIELDS = ['bio', 'specialty', 'years_experience', 'instagram', 'is_active', 'commission_rate'];

    public function __construct(private SyncBarberSchedule $schedule, private ImageStorage $images) {}

    public function create(BarberRequest $request): Barber
    {
        return DB::transaction(function () use ($request) {
            $user = User::create([
                ...$request->safe()->only('name', 'email', 'phone', 'password'),
                'role' => UserRole::Barber,
            ]);
            $barber = $user->barber()->create([
                ...$request->safe()->only(self::PROFILE_FIELDS),
                'photo_path' => $request->hasFile('photo') ? $this->images->store($request->file('photo'), 'barbers') : null,
            ]);
            $barber->services()->sync($request->validated('service_ids', []));

            // Horario inicial: lunes a sábado 9-19 con almuerzo; el barbero lo ajusta luego.
            $this->schedule->handle($barber, EnsureBarberProfile::defaultSchedule());

            return $barber;
        });
    }

    public function update(BarberRequest $request, Barber $barber): Barber
    {
        return DB::transaction(function () use ($request, $barber) {
            $userData = $request->safe()->only('name', 'email', 'phone');
            if ($request->filled('password')) {
                $userData['password'] = $request->validated('password');
            }
            $barber->user->update($userData);
            $barber->update([...$request->safe()->only(self::PROFILE_FIELDS), ...BarberController::photoChange($request, $barber, $this->images)]);
            $barber->services()->sync($request->validated('service_ids', []));

            return $barber;
        });
    }
}
