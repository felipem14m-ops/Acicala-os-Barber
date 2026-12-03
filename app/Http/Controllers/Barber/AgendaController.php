<?php

namespace App\Http\Controllers\Barber;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Queries\AgendaQuery;
use App\Queries\ClientInsights;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AgendaController extends Controller
{
    public function index(Request $request): Response
    {
        $view = $request->input('view') === 'week' ? 'week' : 'day';
        [$from, $to] = AgendaQuery::range($view, $request->input('date'));

        $appointments = AgendaQuery::for($request->user()->barber, $from, $to);

        return Inertia::render('Barber/Agenda', [
            'view' => $view,
            'date' => $from->toDateString(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'profileActive' => $request->user()->barber->is_active,
            'appointments' => AppointmentResource::collection($appointments)->resolve(),
            // Ficha de cada cliente del rango (historial con este barbero, contacto, preferencias).
            'clients' => ClientInsights::for($request->user()->barber, $appointments->pluck('client_id')),
        ]);
    }
}
