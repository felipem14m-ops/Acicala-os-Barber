<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Http\Requests\RescheduleAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** "Mis citas" del cliente: historial, cancelar y reprogramar. */
class AppointmentController extends Controller
{
    public function index(Request $request): Response
    {
        $appointments = $request->user()->appointments()
            ->with('barber.user', 'service', 'review')
            ->orderByDesc('starts_at')
            ->get();

        return Inertia::render('Appointments/Index', [
            'appointments' => AppointmentResource::collection($appointments)->resolve(),
            'cancellationLimitHours' => config('barberia.cancellation_limit_hours'),
        ]);
    }

    public function reschedule(RescheduleAppointmentRequest $request, Appointment $appointment, BookingService $booking): RedirectResponse
    {
        $booking->reschedule($appointment, $request->startsAt(), $request->user());

        Inertia::flash('success', 'Cita reprogramada.');

        return redirect()->route('appointments.index');
    }

    public function cancel(Request $request, Appointment $appointment, BookingService $booking): RedirectResponse
    {
        $this->authorize('update', $appointment);
        $booking->cancel($appointment, $request->user(), $request->string('reason')->toString() ?: null);

        Inertia::flash('success', 'Cita cancelada.');

        return back();
    }
}
