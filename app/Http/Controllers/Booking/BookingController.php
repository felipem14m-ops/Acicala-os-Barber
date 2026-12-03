<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Http\Resources\BarberResource;
use App\Http\Resources\ServiceResource;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Flujo de reserva: servicio -> barbero -> fecha -> horario -> confirmar.
 * Los horarios se piden con una recarga parcial de Inertia (only: ['slots']),
 * así la página nunca se recarga completa.
 */
class BookingController extends Controller
{
    public function create(Request $request, AvailabilityService $availability): Response
    {
        $reschedule = $request->integer('reschedule')
            ? Appointment::with('service', 'barber.user')->findOrFail($request->integer('reschedule'))
            : null;

        if ($reschedule) {
            $this->authorize('update', $reschedule);
        }

        return Inertia::render('Booking/Create', [
            'services' => ServiceResource::collection(Service::active()->orderBy('name')->get())->resolve(),
            'barbers' => BarberResource::collection(Barber::active()->with('user', 'services')->withRating()->get())->resolve(),
            'reschedule' => $reschedule ? AppointmentResource::make($reschedule)->resolve() : null,
            'horizonDays' => config('barberia.booking_horizon_days'),
            'slots' => Inertia::optional(function () use ($request, $availability, $reschedule) {
                $barber = Barber::active()->find($request->integer('barber_id'));
                $service = Service::active()->find($request->integer('service_id'));
                $date = $request->string('date')->toString();

                if (! $barber || ! $service || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                    return [];
                }

                return $availability->slotsFor($barber, $service, $date, $reschedule?->id)->values();
            }),
        ]);
    }

    public function store(StoreAppointmentRequest $request, BookingService $booking): RedirectResponse
    {
        $booking->book(
            $request->user(),
            Barber::findOrFail($request->validated('barber_id')),
            Service::findOrFail($request->validated('service_id')),
            $request->startsAt(),
            $request->validated('notes'),
        );

        Inertia::flash('success', '¡Cita reservada! Te enviamos la confirmación.');

        return redirect()->route('appointments.index');
    }
}
