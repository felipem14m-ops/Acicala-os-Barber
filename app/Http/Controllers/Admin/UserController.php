<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Http\Resources\AdminUserResource;
use App\Models\User;
use App\Services\UserAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Gestión de usuarios del sistema (clientes, barberos y administradores). */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'in:client,barber,admin'],
            'status' => ['nullable', 'in:active,inactive'],
            'per_page' => ['nullable', 'integer', 'in:12,24,48'],
        ]);

        $users = User::query()
            ->adminFilter($filters)
            ->with('barber:id,user_id,photo_path')
            ->withCount('appointments')
            ->orderByDesc('created_at')
            ->paginate($filters['per_page'] ?? 12)
            ->withQueryString()
            ->through(fn (User $u) => AdminUserResource::make($u)->resolve($request));

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'filters' => [
                'q' => $filters['q'] ?? '',
                'role' => $filters['role'] ?? '',
                'status' => $filters['status'] ?? '',
                'per_page' => (int) ($filters['per_page'] ?? 12),
            ],
            'counts' => User::query()->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role'),
            'roles' => collect(UserRole::cases())->map(fn ($r) => ['value' => $r->value, 'label' => $r->label()]),
        ]);
    }

    public function store(UserRequest $request, UserAccountService $accounts): RedirectResponse
    {
        $accounts->create($request);
        Inertia::flash('success', 'Usuario creado.');

        return back();
    }

    public function update(UserRequest $request, User $user, UserAccountService $accounts): RedirectResponse
    {
        $accounts->update($request, $user);
        Inertia::flash('success', 'Usuario actualizado.');

        return back();
    }

    /** Activar / desactivar con un clic desde la lista. */
    public function toggle(Request $request, User $user, UserAccountService $accounts): RedirectResponse
    {
        try {
            Inertia::flash('success', $accounts->toggle($request->user(), $user));
        } catch (ValidationException $e) {
            Inertia::flash('error', collect($e->errors())->flatten()->first());
        }

        return back();
    }

    /** Eliminar un usuario (las reglas están en UserAccountService::delete). */
    public function destroy(Request $request, User $user, UserAccountService $accounts): RedirectResponse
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
