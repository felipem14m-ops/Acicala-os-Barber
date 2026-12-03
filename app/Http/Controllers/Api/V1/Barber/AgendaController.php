<?php

namespace App\Http\Controllers\Api\V1\Barber;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAppointmentStatusRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Queries\AgendaQuery;
use App\Queries\ClientInsights;
use App\Services\BookingService;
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
        [$from, $to] = AgendaQuery::range($view, $request->input('date'));
        $barber = $request->user()->barber;

        $appointments = AgendaQuery::for($barber, $from, $to);

        return response()->json([
            'view' => $view,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'profile_active' => $barber->is_active,
            'data' => AppointmentResource::collection($appointments)->resolve($request),
            // Ficha de cada cliente del rango (historial con este barbero, contacto, preferencias).
            'clients' => ClientInsights::for($barber, $appointments->pluck('client_id')),
        ]);
    }

    /** Barbero asignado o admin (lo valida la policy en el FormRequest). */
    public function updateStatus(UpdateAppointmentStatusRequest $request, Appointment $appointment, BookingService $booking): AppointmentResource
    {
        $booking->markStatus($appointment, AppointmentStatus::from($request->validated('status')));

        return AppointmentResource::make($appointment->load('client', 'barber.user', 'service'));
    }
}
