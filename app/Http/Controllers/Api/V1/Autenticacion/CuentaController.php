<?php

namespace App\Http\Controllers\Api\V1\Autenticacion;

use App\Http\Controllers\Controller;
use App\Http\Resources\UsuarioResource;
use App\Services\AlmacenImagenes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Módulo Cuenta: "Mi perfil" de cualquier rol (datos, foto y resumen de visitas). */
class CuentaController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load('barber');

        return response()->json([
            'data' => UsuarioResource::make($user)->resolve($request),
            'member_since' => $user->created_at?->toDateString(),
            'stats' => $user->isClient() ? $user->clientStats() : null,
        ]);
    }

    public function update(Request $request): UsuarioResource
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $request->user()->update($data);

        return UsuarioResource::make($request->user()->load('barber'));
    }

    /** multipart/form-data con el campo "photo". */
    public function updatePhoto(Request $request, AlmacenImagenes $images): UsuarioResource
    {
        $request->validate(['photo' => AlmacenImagenes::rules(required: true)], [
            'photo.dimensions' => 'La foto debe medir al menos 200×200 px.',
        ]);

        $user = $request->user();
        $user->update(['ruta_avatar' => $images->replace($user->ruta_avatar, $request->file('photo'), 'avatars')]);

        return UsuarioResource::make($user->load('barber'));
    }

    public function destroyPhoto(Request $request, AlmacenImagenes $images): UsuarioResource
    {
        $user = $request->user();
        $images->delete($user->ruta_avatar);
        $user->update(['ruta_avatar' => null]);

        return UsuarioResource::make($user->load('barber'));
    }
}
