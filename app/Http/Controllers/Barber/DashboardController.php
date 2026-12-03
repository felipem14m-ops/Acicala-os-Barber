<?php

namespace App\Http\Controllers\Barber;

use App\Http\Controllers\Controller;
use App\Queries\BarberDashboard;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Inicio del barbero: sus próximas citas, cortes realizados por día,
 * ganancias y su tarjeta de perfil (con la foto que cargó el admin).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, BarberDashboard $dashboard): Response
    {
        return Inertia::render('Barber/Dashboard', $dashboard->build($request->user()->barber()->firstOrFail()));
    }
}
