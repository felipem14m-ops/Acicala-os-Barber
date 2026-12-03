<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Services\ImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Módulo Cuenta: "Mi perfil" de cualquier rol (datos, foto y resumen de visitas). */
class AccountController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load('barber');

        return response()->json([
            'data' => UserResource::make($user)->resolve($request),
            'member_since' => $user->created_at?->toDateString(),
            'stats' => $user->isClient() ? $user->clientStats() : null,
        ]);
    }

    public function update(Request $request): UserResource
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $request->user()->update($data);

        return UserResource::make($request->user()->load('barber'));
    }

    /** multipart/form-data con el campo "photo". */
    public function updatePhoto(Request $request, ImageStorage $images): UserResource
    {
        $request->validate(['photo' => ImageStorage::rules(required: true)], [
            'photo.dimensions' => 'La foto debe medir al menos 200×200 px.',
        ]);

        $user = $request->user();
        $user->update(['avatar_path' => $images->replace($user->avatar_path, $request->file('photo'), 'avatars')]);

        return UserResource::make($user->load('barber'));
    }

    public function destroyPhoto(Request $request, ImageStorage $images): UserResource
    {
        $user = $request->user();
        $images->delete($user->avatar_path);
        $user->update(['avatar_path' => null]);

        return UserResource::make($user->load('barber'));
    }
}
