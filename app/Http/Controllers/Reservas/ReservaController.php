<?php

namespace App\Http\Controllers\Reservas;

use App\Http\Controllers\Controller;
use App\Http\Requests\CrearCitaRequest;
use App\Http\Resources\BarberoResource;
use App\Http\Resources\CitaResource;
use App\Http\Resources\ServicioResource;
use App\Models\Barbero;
use App\Models\Cita;
use App\Models\Servicio;
use App\Services\DisponibilidadService;
use App\Services\ReservaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Flujo de reserva: servicio -> barbero -> fecha -> horario -> confirmar.
 * Los horarios se piden con una recarga parcial de Inertia (only: ['slots']),
 * así la página nunca se recarga completa.
 */
class ReservaController extends Controller
{
    public function create(Request $request, DisponibilidadService $availability): Response
    {
        $reschedule = $request->integer('reschedule')
            ? Cita::with('service', 'barber.user')->findOrFail($request->integer('reschedule'))
            : null;

        if ($reschedule) {
            $this->authorize('update', $reschedule);
        }

        return Inertia::render('Reservas/Crear', [
            'services' => ServicioResource::collection(Servicio::active()->orderBy('name')->get())->resolve(),
            'barbers' => BarberoResource::collection(Barbero::active()->with('user', 'services')->withRating()->get())->resolve(),
            'reschedule' => $reschedule ? CitaResource::make($reschedule)->resolve() : null,
            'horizonDays' => config('barberia.booking_horizon_days'),
            'slots' => Inertia::optional(function () use ($request, $availability, $reschedule) {
                $barber = Barbero::active()->find($request->integer('barbero_id'));
                $service = Servicio::active()->find($request->integer('servicio_id'));
                $date = $request->string('date')->toString();

                if (! $barber || ! $service || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                    return [];
                }

                return $availability->slotsFor($barber, $service, $date, $reschedule?->id)->values();
            }),
        ]);
    }

    public function store(CrearCitaRequest $request, ReservaService $booking): RedirectResponse
    {
        $booking->book(
            $request->user(),
            Barbero::findOrFail($request->validated('barbero_id')),
            Servicio::findOrFail($request->validated('servicio_id')),
            $request->startsAt(),
            $request->validated('notes'),
        );

        Inertia::flash('success', '¡Cita reservada! Te enviamos la confirmación.');

        return redirect()->route('appointments.index');
    }
}
