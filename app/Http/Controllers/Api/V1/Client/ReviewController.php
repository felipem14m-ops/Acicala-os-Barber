<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Appointment;
use Illuminate\Http\JsonResponse;

/** Módulo Cliente: calificar una cita atendida (1 a 5 estrellas). */
class ReviewController extends Controller
{
    public function store(ReviewRequest $request, Appointment $appointment): JsonResponse
    {
        $review = $appointment->review()->create([
            'client_id' => $appointment->client_id,
            'barber_id' => $appointment->barber_id,
            ...$request->validated(),
        ]);

        return ReviewResource::make($review)->response()->setStatusCode(201);
    }
}
