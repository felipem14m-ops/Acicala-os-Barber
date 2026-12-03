<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Http\Resources\AdminUserResource;
use App\Models\User;
use App\Services\UserAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Módulo Admin: usuarios (clientes, barberos y administradores). */
class UserController extends Controller
{
    /** ?q=&role=client|barber|admin&status=active|inactive&page= */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'in:client,barber,admin'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $users = User::query()
            ->adminFilter($filters)
            ->with('barber:id,user_id,photo_path')
            ->withCount('appointments')
            ->orderByDesc('created_at')
            ->paginate(15);

        return AdminUserResource::collection($users)->additional(['meta' => [
            'counts' => User::query()->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role'),
            'roles' => collect(UserRole::cases())->map(fn ($r) => ['value' => $r->value, 'label' => $r->label()]),
        ]]);
    }

    public function show(User $user): AdminUserResource
    {
        return AdminUserResource::make($user->load('barber')->loadCount('appointments'));
    }

    public function store(UserRequest $request, UserAccountService $accounts): JsonResponse
    {
        $user = $accounts->create($request)->loadCount('appointments');

        return AdminUserResource::make($user)->response()->setStatusCode(201);
    }

    public function update(UserRequest $request, User $user, UserAccountService $accounts): AdminUserResource
    {
        return AdminUserResource::make($accounts->update($request, $user)->loadCount('appointments'));
    }

    /** Activar / desactivar. 422 si intentas desactivarte a ti mismo. */
    public function toggle(Request $request, User $user, UserAccountService $accounts): JsonResponse
    {
        $message = $accounts->toggle($request->user(), $user);

        return response()->json([
            'message' => $message,
            'data' => AdminUserResource::make($user->loadCount('appointments'))->resolve($request),
        ]);
    }

    /** 422 si es tu cuenta, el único admin activo o tiene historial de citas. */
    public function destroy(Request $request, User $user, UserAccountService $accounts): JsonResponse
    {
        $accounts->delete($request->user(), $user);

        return response()->json(['message' => "Usuario {$user->name} eliminado."]);
    }
}
