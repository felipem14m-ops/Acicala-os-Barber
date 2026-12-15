<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\RolUsuario;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UsuarioRequest;
use App\Http\Resources\UsuarioAdminResource;
use App\Models\Usuario;
use App\Services\CuentaUsuarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Módulo Admin: usuarios (clientes, barberos y administradores). */
class UsuarioController extends Controller
{
    /** ?q=&role=client|barber|admin&status=active|inactive&page= */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'in:client,barber,admin'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $users = Usuario::query()
            ->adminFilter($filters)
            ->with('barber:id,usuario_id,ruta_foto')
            ->withCount('appointments')
            ->orderByDesc('created_at')
            ->paginate(15);

        return UsuarioAdminResource::collection($users)->additional(['meta' => [
            'counts' => Usuario::query()->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role'),
            'roles' => collect(RolUsuario::cases())->map(fn ($r) => ['value' => $r->value, 'label' => $r->label()]),
        ]]);
    }

    public function show(Usuario $user): UsuarioAdminResource
    {
        return UsuarioAdminResource::make($user->load('barber')->loadCount('appointments'));
    }

    public function store(UsuarioRequest $request, CuentaUsuarioService $accounts): JsonResponse
    {
        $user = $accounts->create($request)->loadCount('appointments');

        return UsuarioAdminResource::make($user)->response()->setStatusCode(201);
    }

    public function update(UsuarioRequest $request, Usuario $user, CuentaUsuarioService $accounts): UsuarioAdminResource
    {
        return UsuarioAdminResource::make($accounts->update($request, $user)->loadCount('appointments'));
    }

    /** Activar / desactivar. 422 si intentas desactivarte a ti mismo. */
    public function toggle(Request $request, Usuario $user, CuentaUsuarioService $accounts): JsonResponse
    {
        $message = $accounts->toggle($request->user(), $user);

        return response()->json([
            'message' => $message,
            'data' => UsuarioAdminResource::make($user->loadCount('appointments'))->resolve($request),
        ]);
    }

    /** 422 si es tu cuenta, el único admin activo o tiene historial de citas. */
    public function destroy(Request $request, Usuario $user, CuentaUsuarioService $accounts): JsonResponse
    {
        $accounts->delete($request->user(), $user);

        return response()->json(['message' => "Usuario {$user->name} eliminado."]);
    }
}
