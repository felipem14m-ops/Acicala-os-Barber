<?php

namespace App\Http\Controllers\Api\V1\Cliente;

use App\Http\Controllers\Controller;
use App\Http\Requests\CrearCitaRequest;
use App\Http\Requests\ReprogramarCitaRequest;
use App\Http\Resources\CitaResource;
use App\Models\Barbero;
use App\Models\Cita;
use App\Models\Servicio;
use App\Services\ReservaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Módulo Cliente: reservar, consultar, reprogramar y cancelar sus citas. */
class CitaController extends Controller
{
    /** Historial del cliente: ?scope=upcoming|past (sin scope: todas). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $appointments = $request->user()->appointments()
            ->with('barber.user', 'service', 'review')
            ->when($request->input('scope') === 'upcoming', fn ($q) => $q->upcoming()->blocking())
            ->when($request->input('scope') === 'past', fn ($q) => $q->where('inicia_en', '<', now()))
            ->orderByDesc('inicia_en')
            ->paginate(20);

        return CitaResource::collection($appointments)
            ->additional(['meta' => ['cancellation_limit_hours' => config('barberia.cancellation_limit_hours')]]);
    }

    public function store(CrearCitaRequest $request, ReservaService $booking): CitaResource
    {
        $appointment = $booking->book(
            $request->user(),
            Barbero::findOrFail($request->validated('barbero_id')),
            Servicio::findOrFail($request->validated('servicio_id')),
            $request->startsAt(),
            $request->validated('notes'),
        );

        return CitaResource::make($appointment->load('barber.user', 'service'));
    }

    public function show(Cita $appointment): CitaResource
    {
        $this->authorize('view', $appointment);

        return CitaResource::make($appointment->load('client', 'barber.user', 'service', 'review'));
    }

    public function reschedule(ReprogramarCitaRequest $request, Cita $appointment, ReservaService $booking): CitaResource
    {
        return CitaResource::make(
            $booking->reschedule($appointment, $request->startsAt(), $request->user())->load('barber.user', 'service')
        );
    }

    public function cancel(Request $request, Cita $appointment, ReservaService $booking): CitaResource
    {
        $this->authorize('update', $appointment);
        $request->validate(['reason' => ['nullable', 'string', 'max:255']]);

        return CitaResource::make(
            $booking->cancel($appointment, $request->user(), $request->input('reason'))->load('barber.user', 'service')
        );
    }
}
