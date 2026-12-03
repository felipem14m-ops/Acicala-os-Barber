<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\RescheduleAppointmentRequest;
use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Módulo Cliente: reservar, consultar, reprogramar y cancelar sus citas. */
class AppointmentController extends Controller
{
    /** Historial del cliente: ?scope=upcoming|past (sin scope: todas). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $appointments = $request->user()->appointments()
            ->with('barber.user', 'service', 'review')
            ->when($request->input('scope') === 'upcoming', fn ($q) => $q->upcoming()->blocking())
            ->when($request->input('scope') === 'past', fn ($q) => $q->where('starts_at', '<', now()))
            ->orderByDesc('starts_at')
            ->paginate(20);

        return AppointmentResource::collection($appointments)
            ->additional(['meta' => ['cancellation_limit_hours' => config('barberia.cancellation_limit_hours')]]);
    }

    public function store(StoreAppointmentRequest $request, BookingService $booking): AppointmentResource
    {
        $appointment = $booking->book(
            $request->user(),
            Barber::findOrFail($request->validated('barber_id')),
            Service::findOrFail($request->validated('service_id')),
            $request->startsAt(),
            $request->validated('notes'),
        );

        return AppointmentResource::make($appointment->load('barber.user', 'service'));
    }

    public function show(Appointment $appointment): AppointmentResource
    {
        $this->authorize('view', $appointment);

        return AppointmentResource::make($appointment->load('client', 'barber.user', 'service', 'review'));
    }

    public function reschedule(RescheduleAppointmentRequest $request, Appointment $appointment, BookingService $booking): AppointmentResource
    {
        return AppointmentResource::make(
            $booking->reschedule($appointment, $request->startsAt(), $request->user())->load('barber.user', 'service')
        );
    }

    public function cancel(Request $request, Appointment $appointment, BookingService $booking): AppointmentResource
    {
        $this->authorize('update', $appointment);
        $request->validate(['reason' => ['nullable', 'string', 'max:255']]);

        return AppointmentResource::make(
            $booking->cancel($appointment, $request->user(), $request->input('reason'))->load('barber.user', 'service')
        );
    }
}
