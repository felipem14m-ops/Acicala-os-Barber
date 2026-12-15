<?php

namespace App\Http\Controllers\Barbero;

use App\Actions\SincronizarHorarioBarbero;
use App\Http\Controllers\Controller;
use App\Http\Requests\HorarioRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Horario laboral, descansos y días bloqueados del barbero autenticado. */
class HorarioController extends Controller
{
    public function edit(Request $request): Response
    {
        $barber = $request->user()->barber;

        return Inertia::render('Barbero/Horario', [
            'days' => SincronizarHorarioBarbero::present($barber),
            'blockedDays' => $barber->blockedDays()->whereDate('date', '>=', today())->orderBy('date')
                ->get(['id', 'date', 'reason']),
        ]);
    }

    public function update(HorarioRequest $request, SincronizarHorarioBarbero $sync): RedirectResponse
    {
        $sync->handle($request->user()->barber, $request->validated('days'));

        Inertia::flash('success', 'Horario guardado.');

        return back();
    }
}
