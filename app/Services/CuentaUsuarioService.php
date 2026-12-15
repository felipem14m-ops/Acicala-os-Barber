<?php

namespace App\Services;

use App\Actions\AsegurarPerfilBarbero;
use App\Enums\RolUsuario;
use App\Http\Requests\Admin\UsuarioRequest;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reglas de gestión de usuarios del administrador (web y API).
 * Los errores de negocio se lanzan como ValidationException para que
 * la web los muestre como aviso y la API como 422.
 */
class CuentaUsuarioService
{
    public function __construct(private AsegurarPerfilBarbero $barberProfile, private AlmacenImagenes $images) {}

    public function create(UsuarioRequest $request): Usuario
    {
        return DB::transaction(function () use ($request) {
            $user = Usuario::create($request->safe()->only('name', 'email', 'phone', 'password', 'role', 'activo'));
            $this->barberProfile->handle($user); // si es barbero, le crea su ficha (inactiva hasta asignarle servicios)

            return $user;
        });
    }

    public function update(UsuarioRequest $request, Usuario $user): Usuario
    {
        return DB::transaction(function () use ($request, $user) {
            $data = $request->safe()->only('name', 'email', 'phone', 'role', 'activo');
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
    public function toggle(Usuario $actor, Usuario $user): string
    {
        if ($user->is($actor)) {
            throw ValidationException::withMessages(['user' => 'No puedes desactivar tu propia cuenta.']);
        }

        $user->update(['activo' => ! $user->activo]);
        $this->syncSideEffects($user);

        $future = $user->barber?->appointments()->blocking()->upcoming()->count() ?? 0;
        $message = $user->activo ? 'Usuario activado.' : 'Usuario desactivado.';
        if (! $user->activo && $future) {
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
    public function delete(Usuario $actor, Usuario $user): void
    {
        if ($user->is($actor)) {
            throw ValidationException::withMessages(['user' => 'No puedes eliminar tu propia cuenta.']);
        }

        if ($user->role === RolUsuario::Admin && Usuario::where('role', RolUsuario::Admin)->where('activo', true)->whereKeyNot($user->id)->doesntExist()) {
            throw ValidationException::withMessages(['user' => 'No puedes eliminar al único administrador activo.']);
        }

        $user->loadMissing('barber.portfolio');
        $history = $user->appointments()->count() + ($user->barber?->appointments()->count() ?? 0);
        if ($history > 0) {
            throw ValidationException::withMessages(['user' => "No se puede eliminar: tiene {$history} citas en su historial. Desactívalo en su lugar."]);
        }

        // Archivos del barbero (foto y portafolio) que quedarían huérfanos.
        $files = collect([$user->barber?->ruta_foto, $user->ruta_avatar])
            ->merge($user->barber?->portfolio->pluck('ruta_imagen') ?? [])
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
    public function syncSideEffects(Usuario $user): void
    {
        if ($user->role === RolUsuario::Barber) {
            $barber = $this->barberProfile->handle($user);
            if (! $user->activo && $barber->activo) {
                $barber->update(['activo' => false]);
            }
        } elseif ($user->barber) {
            $user->barber->update(['activo' => false]);
        }

        if (! $user->activo) {
            $user->tokens()->delete();
        }
    }
}
