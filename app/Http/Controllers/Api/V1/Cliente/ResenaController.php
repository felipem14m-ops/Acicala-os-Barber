<?php

namespace App\Http\Controllers\Api\V1\Cliente;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResenaRequest;
use App\Http\Resources\ResenaResource;
use App\Models\Cita;
use Illuminate\Http\JsonResponse;

/** Módulo Cliente: calificar una cita atendida (1 a 5 estrellas). */
class ResenaController extends Controller
{
    public function store(ResenaRequest $request, Cita $appointment): JsonResponse
    {
        $review = $appointment->review()->create([
            'cliente_id' => $appointment->cliente_id,
            'barbero_id' => $appointment->barbero_id,
            ...$request->validated(),
        ]);

        return ResenaResource::make($review)->response()->setStatusCode(201);
    }
}
