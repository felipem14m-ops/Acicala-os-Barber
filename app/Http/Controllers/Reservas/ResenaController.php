<?php

namespace App\Http\Controllers\Reservas;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResenaRequest;
use App\Models\Cita;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/** El cliente califica una cita ya atendida (una sola vez; lo valida la policy). */
class ResenaController extends Controller
{
    public function store(ResenaRequest $request, Cita $appointment): RedirectResponse
    {
        $appointment->review()->create([
            'cliente_id' => $appointment->cliente_id,
            'barbero_id' => $appointment->barbero_id,
            ...$request->validated(),
        ]);

        Inertia::flash('success', '¡Gracias por tu calificación!');

        return back();
    }
}
