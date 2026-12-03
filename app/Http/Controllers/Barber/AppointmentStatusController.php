<?php

namespace App\Http\Controllers\Barber;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAppointmentStatusRequest;
use App\Models\Appointment;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/** Marcar una cita como atendida / no asistió. */
class AppointmentStatusController extends Controller
{
    public function __invoke(UpdateAppointmentStatusRequest $request, Appointment $appointment, BookingService $booking): RedirectResponse
    {
        $status = AppointmentStatus::from($request->validated('status'));
        $booking->markStatus($appointment, $status);

        Inertia::flash('success', "Cita marcada como «{$status->label()}».");

        return back();
    }
}
