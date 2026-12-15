<?php

namespace App\Http\Controllers\Barbero;

use App\Enums\EstadoCita;
use App\Http\Controllers\Controller;
use App\Http\Requests\ActualizarEstadoCitaRequest;
use App\Models\Cita;
use App\Services\ReservaService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/** Marcar una cita como atendida / no asistió. */
class EstadoCitaController extends Controller
{
    public function __invoke(ActualizarEstadoCitaRequest $request, Cita $appointment, ReservaService $booking): RedirectResponse
    {
        $status = EstadoCita::from($request->validated('status'));
        $booking->markStatus($appointment, $status);

        Inertia::flash('success', "Cita marcada como «{$status->label()}».");

        return back();
    }
}
