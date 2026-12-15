<?php

namespace App\Http\Controllers\Reservas;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReprogramarCitaRequest;
use App\Http\Resources\CitaResource;
use App\Models\Cita;
use App\Services\ReservaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** "Mis citas" del cliente: historial, cancelar y reprogramar. */
class CitaController extends Controller
{
    public function index(Request $request): Response
    {
        $appointments = $request->user()->appointments()
            ->with('barber.user', 'service', 'review')
            ->orderByDesc('inicia_en')
            ->get();

        return Inertia::render('Citas/Listado', [
            'appointments' => CitaResource::collection($appointments)->resolve(),
            'cancellationLimitHours' => config('barberia.cancellation_limit_hours'),
        ]);
    }

    public function reschedule(ReprogramarCitaRequest $request, Cita $appointment, ReservaService $booking): RedirectResponse
    {
        $booking->reschedule($appointment, $request->startsAt(), $request->user());

        Inertia::flash('success', 'Cita reprogramada.');

        return redirect()->route('appointments.index');
    }

    public function cancel(Request $request, Cita $appointment, ReservaService $booking): RedirectResponse
    {
        $this->authorize('update', $appointment);
        $booking->cancel($appointment, $request->user(), $request->string('reason')->toString() ?: null);

        Inertia::flash('success', 'Cita cancelada.');

        return back();
    }
}
