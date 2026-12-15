<?php

namespace App\Http\Controllers\Api\V1\Barbero;

use App\Enums\EstadoCita;
use App\Http\Controllers\Controller;
use App\Http\Requests\ActualizarEstadoCitaRequest;
use App\Http\Resources\CitaResource;
use App\Models\Cita;
use App\Queries\ConsultaAgenda;
use App\Queries\ResumenCliente;
use App\Services\ReservaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Módulo Barbero: agenda del día/semana y cambio de estado de las citas. */
class AgendaController extends Controller
{
    /** ?view=day|week&date=YYYY-MM-DD */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'view' => ['nullable', 'in:day,week'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $view = $request->input('view') === 'week' ? 'week' : 'day';
        [$from, $to] = ConsultaAgenda::range($view, $request->input('date'));
        $barber = $request->user()->barber;

        $appointments = ConsultaAgenda::for($barber, $from, $to);

        return response()->json([
            'view' => $view,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'profile_active' => $barber->activo,
            'data' => CitaResource::collection($appointments)->resolve($request),
            // Ficha de cada cliente del rango (historial con este barbero, contacto, preferencias).
            'clients' => ResumenCliente::for($barber, $appointments->pluck('cliente_id')),
        ]);
    }

    /** Barbero asignado o admin (lo valida la policy en el FormRequest). */
    public function updateStatus(ActualizarEstadoCitaRequest $request, Cita $appointment, ReservaService $booking): CitaResource
    {
        $booking->markStatus($appointment, EstadoCita::from($request->validated('status')));

        return CitaResource::make($appointment->load('client', 'barber.user', 'service'));
    }
}
