<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Autenticación por token (Sanctum) para la app Flutter. */
class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([...$request->safe()->only('name', 'email', 'phone', 'password'), 'role' => UserRole::Client]);
        $user->forceFill(['data_consent_at' => now()])->save();

        return $this->tokenResponse($user, $request->input('device_name', 'flutter'), 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $request->ensureIsNotRateLimited();

        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            $request->failed();
        }

        $request->succeeded();

        if (! $user->is_active) {
            throw ValidationException::withMessages(['email' => 'Tu cuenta está desactivada. Comunícate con la barbería.']);
        }

        return $this->tokenResponse($user, $request->input('device_name', 'flutter'));
    }

    public function me(Request $request): UserResource
    {
        return UserResource::make($request->user()->load('barber'));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    /** Cierra la sesión en todos los dispositivos. */
    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return response()->json(['message' => 'Sesión cerrada en todos los dispositivos.']);
    }

    private function tokenResponse(User $user, string $device, int $status = 200): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken($device)->plainTextToken,
            'user' => UserResource::make($user->load('barber')),
        ], $status);
    }
}
