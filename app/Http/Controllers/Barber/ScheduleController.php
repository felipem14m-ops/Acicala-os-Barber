<?php

namespace App\Http\Controllers\Barber;

use App\Actions\SyncBarberSchedule;
use App\Http\Controllers\Controller;
use App\Http\Requests\ScheduleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Horario laboral, descansos y días bloqueados del barbero autenticado. */
class ScheduleController extends Controller
{
    public function edit(Request $request): Response
    {
        $barber = $request->user()->barber;

        return Inertia::render('Barber/Schedule', [
            'days' => SyncBarberSchedule::present($barber),
            'blockedDays' => $barber->blockedDays()->whereDate('date', '>=', today())->orderBy('date')
                ->get(['id', 'date', 'reason']),
        ]);
    }

    public function update(ScheduleRequest $request, SyncBarberSchedule $sync): RedirectResponse
    {
        $sync->handle($request->user()->barber, $request->validated('days'));

        Inertia::flash('success', 'Horario guardado.');

        return back();
    }
}
