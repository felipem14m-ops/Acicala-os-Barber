<?php

namespace App\Http\Controllers\Barbero;

use App\Http\Controllers\Controller;
use App\Http\Resources\CitaResource;
use App\Queries\ConsultaAgenda;
use App\Queries\ResumenCliente;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AgendaController extends Controller
{
    public function index(Request $request): Response
    {
        $view = $request->input('view') === 'week' ? 'week' : 'day';
        [$from, $to] = ConsultaAgenda::range($view, $request->input('date'));

        $appointments = ConsultaAgenda::for($request->user()->barber, $from, $to);

        return Inertia::render('Barbero/Agenda', [
            'view' => $view,
            'date' => $from->toDateString(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'profileActive' => $request->user()->barber->activo,
            'appointments' => CitaResource::collection($appointments)->resolve(),
            // Ficha de cada cliente del rango (historial con este barbero, contacto, preferencias).
            'clients' => ResumenCliente::for($request->user()->barber, $appointments->pluck('cliente_id')),
        ]);
    }
}
