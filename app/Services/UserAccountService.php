<?php

namespace App\Services;

use App\Actions\EnsureBarberProfile;
use App\Enums\UserRole;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reglas de gestión de usuarios del administrador (web y API).
 * Los errores de negocio se lanzan como ValidationException para que
 * la web los muestre como aviso y la API como 422.
 */
class UserAccountService
{
    public function __construct(private EnsureBarberProfile $barberProfile, private ImageStorage $images) {}

    public function create(UserRequest $request): User
    {
        return DB::transaction(function () use ($request) {
            $user = User::create($request->safe()->only('name', 'email', 'phone', 'password', 'role', 'is_active'));
            $this->barberProfile->handle($user); // si es barbero, le crea su ficha (inactiva hasta asignarle servicios)

            return $user;
        });
    }

    public function update(UserRequest $request, User $user): User
    {
        return DB::transaction(function () use ($request, $user) {
            $data = $request->safe()->only('name', 'email', 'phone', 'role', 'is_active');
            if ($request->filled('password')) {
                $data['password'] = $request->validated('password');
            }
            $user->update($data);
            $this->syncSideEffects($user->fresh());

            return $user->fresh();
        });
    }

    /**
     * Activa / desactiva la cuenta y devuelve el mensaje para el administrador.
     *
     * @throws ValidationException
     */
    public function toggle(User $actor, User $user): string
    {
        if ($user->is($actor)) {
            throw ValidationException::withMessages(['user' => 'No puedes desactivar tu propia cuenta.']);
        }

        $user->update(['is_active' => ! $user->is_active]);
        $this->syncSideEffects($user);

        $future = $user->barber?->appointments()->blocking()->upcoming()->count() ?? 0;
        $message = $user->is_active ? 'Usuario activado.' : 'Usuario desactivado.';
        if (! $user->is_active && $future) {
            $message .= " Ojo: tiene {$future} citas futuras como barbero; cancélalas o avisa a los clientes.";
        }

        return $message;
    }

    /**
     * Elimina un usuario sin perder información:
     * - No puedes eliminarte a ti mismo ni al último administrador activo.
     * - Si tiene citas (como cliente o como barbero) no se elimina: se debe desactivar.
     *
     * @throws ValidationException
     */
    public function delete(User $actor, User $user): void
    {
        if ($user->is($actor)) {
            throw ValidationException::withMessages(['user' => 'No puedes eliminar tu propia cuenta.']);
        }

        if ($user->role === UserRole::Admin && User::where('role', UserRole::Admin)->where('is_active', true)->whereKeyNot($user->id)->doesntExist()) {
            throw ValidationException::withMessages(['user' => 'No puedes eliminar al único administrador activo.']);
        }

        $user->loadMissing('barber.portfolio');
        $history = $user->appointments()->count() + ($user->barber?->appointments()->count() ?? 0);
        if ($history > 0) {
            throw ValidationException::withMessages(['user' => "No se puede eliminar: tiene {$history} citas en su historial. Desactívalo en su lugar."]);
        }

        // Archivos del barbero (foto y portafolio) que quedarían huérfanos.
        $files = collect([$user->barber?->photo_path, $user->avatar_path])
            ->merge($user->barber?->portfolio->pluck('image_path') ?? [])
            ->filter();

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->notifications()->delete();
            $user->delete(); // la ficha de barbero, horarios y tokens de dispositivo se borran en cascada
        });

        $files->each(fn ($path) => $this->images->delete($path));
    }

    /**
     * Efectos al cambiar rol o estado:
     * - Barbero: tiene ficha; si su cuenta se desactiva, deja de recibir reservas.
     * - Deja de ser barbero: su ficha queda inactiva (se conserva el historial).
     * - Cuenta desactivada: se cierran sus sesiones de la app (tokens).
     */
    public function syncSideEffects(User $user): void
    {
        if ($user->role === UserRole::Barber) {
            $barber = $this->barberProfile->handle($user);
            if (! $user->is_active && $barber->is_active) {
                $barber->update(['is_active' => false]);
            }
        } elseif ($user->barber) {
            $user->barber->update(['is_active' => false]);
        }

        if (! $user->is_active) {
            $user->tokens()->delete();
        }
    }
}
