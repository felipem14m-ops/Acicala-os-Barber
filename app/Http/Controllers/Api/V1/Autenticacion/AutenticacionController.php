<?php

namespace App\Http\Controllers\Api\V1\Autenticacion;

use App\Enums\RolUsuario;
use App\Http\Controllers\Controller;
use App\Http\Requests\Autenticacion\IniciarSesionRequest;
use App\Http\Requests\Autenticacion\RegistroRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Autenticación por token (Sanctum) para la app Flutter. */
class AutenticacionController extends Controller
{
    public function register(RegistroRequest $request): JsonResponse
    {
        $user = Usuario::create([...$request->safe()->only('name', 'email', 'phone', 'password'), 'role' => RolUsuario::Client]);
        $user->forceFill(['consentimiento_datos_en' => now()])->save();

        return $this->tokenResponse($user, $request->input('device_name', 'flutter'), 201);
    }

    public function login(IniciarSesionRequest $request): JsonResponse
    {
        $request->ensureIsNotRateLimited();

        $user = Usuario::where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            $request->failed();
        }

        $request->succeeded();

        if (! $user->activo) {
            throw ValidationException::withMessages(['email' => 'Tu cuenta está desactivada. Comunícate con la barbería.']);
        }

        return $this->tokenResponse($user, $request->input('device_name', 'flutter'));
    }

    public function me(Request $request): UsuarioResource
    {
        return UsuarioResource::make($request->user()->load('barber'));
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

    private function tokenResponse(Usuario $user, string $device, int $status = 200): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken($device)->plainTextToken,
            'user' => UsuarioResource::make($user->load('barber')),
        ], $status);
    }
}
