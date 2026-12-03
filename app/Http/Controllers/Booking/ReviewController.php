<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewRequest;
use App\Models\Appointment;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/** El cliente califica una cita ya atendida (una sola vez; lo valida la policy). */
class ReviewController extends Controller
{
    public function store(ReviewRequest $request, Appointment $appointment): RedirectResponse
    {
        $appointment->review()->create([
            'client_id' => $appointment->client_id,
            'barber_id' => $appointment->barber_id,
            ...$request->validated(),
        ]);

        Inertia::flash('success', '¡Gracias por tu calificación!');

        return back();
    }
}
