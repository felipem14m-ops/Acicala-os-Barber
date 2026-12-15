<?php

namespace App\Http\Controllers\Api\V1\Notificaciones;

use App\Http\Controllers\Controller;
use App\Models\TokenDispositivo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Módulo Notificaciones: tokens FCM de los dispositivos (push). */
class DispositivoController extends Controller
{
    /** Registrar token FCM del dispositivo (llamar al iniciar sesión en Flutter). */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:500'],
            'platform' => ['required', 'in:android,ios,web'],
        ]);

        TokenDispositivo::updateOrCreate(
            ['token' => $data['token']],
            ['usuario_id' => $request->user()->id, 'platform' => $data['platform'], 'ultimo_uso_en' => now()],
        );

        return response()->json(['message' => 'Dispositivo registrado.'], 201);
    }

    public function destroy(Request $request, string $token): JsonResponse
    {
        $request->user()->deviceTokens()->where('token', $token)->delete();

        return response()->json(['message' => 'Dispositivo eliminado.']);
    }
}
