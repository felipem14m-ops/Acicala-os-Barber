<?php

namespace App\Http\Controllers\Barbero;

use App\Http\Controllers\Controller;
use App\Queries\PanelBarbero;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Inicio del barbero: sus próximas citas, cortes realizados por día,
 * ganancias y su tarjeta de perfil (con la foto que cargó el admin).
 */
class PanelController extends Controller
{
    public function __invoke(Request $request, PanelBarbero $dashboard): Response
    {
        return Inertia::render('Barbero/Panel', $dashboard->build($request->user()->barber()->firstOrFail()));
    }
}
