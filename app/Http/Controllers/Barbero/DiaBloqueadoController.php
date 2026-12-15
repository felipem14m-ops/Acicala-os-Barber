<?php

namespace App\Http\Controllers\Barbero;

use App\Http\Controllers\Controller;
use App\Http\Requests\DiaBloqueadoRequest;
use App\Models\DiaBloqueado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DiaBloqueadoController extends Controller
{
    public function store(DiaBloqueadoRequest $request): RedirectResponse
    {
        $request->user()->barber->blockedDays()->updateOrCreate(
            ['date' => $request->validated('date')],
            ['reason' => $request->validated('reason')],
        );

        Inertia::flash('success', 'Día bloqueado.');

        return back();
    }

    public function destroy(Request $request, DiaBloqueado $blockedDay): RedirectResponse
    {
        abort_unless($blockedDay->barbero_id === $request->user()->barber?->id, 403);
        $blockedDay->delete();

        Inertia::flash('success', 'Día desbloqueado.');

        return back();
    }
}
