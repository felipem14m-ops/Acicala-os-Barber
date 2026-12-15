<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RolUsuario;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UsuarioRequest;
use App\Http\Resources\UsuarioAdminResource;
use App\Models\Usuario;
use App\Services\CuentaUsuarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Gestión de usuarios del sistema (clientes, barberos y administradores). */
class UsuarioController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'in:client,barber,admin'],
            'status' => ['nullable', 'in:active,inactive'],
            'per_page' => ['nullable', 'integer', 'in:12,24,48'],
        ]);

        $users = Usuario::query()
            ->adminFilter($filters)
            ->with('barber:id,usuario_id,ruta_foto')
            ->withCount('appointments')
            ->orderByDesc('created_at')
            ->paginate($filters['per_page'] ?? 12)
            ->withQueryString()
            ->through(fn (Usuario $u) => UsuarioAdminResource::make($u)->resolve($request));

        return Inertia::render('Admin/Usuarios', [
            'users' => $users,
            'filters' => [
                'q' => $filters['q'] ?? '',
                'role' => $filters['role'] ?? '',
                'status' => $filters['status'] ?? '',
                'per_page' => (int) ($filters['per_page'] ?? 12),
            ],
            'counts' => Usuario::query()->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role'),
            'roles' => collect(RolUsuario::cases())->map(fn ($r) => ['value' => $r->value, 'label' => $r->label()]),
        ]);
    }

    public function store(UsuarioRequest $request, CuentaUsuarioService $accounts): RedirectResponse
    {
        $accounts->create($request);
        Inertia::flash('success', 'Usuario creado.');

        return back();
    }

    public function update(UsuarioRequest $request, Usuario $user, CuentaUsuarioService $accounts): RedirectResponse
    {
        $accounts->update($request, $user);
        Inertia::flash('success', 'Usuario actualizado.');

        return back();
    }

    /** Activar / desactivar con un clic desde la lista. */
    public function toggle(Request $request, Usuario $user, CuentaUsuarioService $accounts): RedirectResponse
    {
        try {
            Inertia::flash('success', $accounts->toggle($request->user(), $user));
        } catch (ValidationException $e) {
            Inertia::flash('error', collect($e->errors())->flatten()->first());
        }

        return back();
    }

    /** Eliminar un usuario (las reglas están en CuentaUsuarioService::delete). */
    public function destroy(Request $request, Usuario $user, CuentaUsuarioService $accounts): RedirectResponse
    {
        try {
            $accounts->delete($request->user(), $user);
            Inertia::flash('success', "Usuario {$user->name} eliminado.");
        } catch (ValidationException $e) {
            Inertia::flash('error', collect($e->errors())->flatten()->first());
        }

        return back();
    }
}
