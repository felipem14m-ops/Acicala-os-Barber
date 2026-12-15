<?php

namespace App\Http\Controllers\Barbero;

use App\Http\Controllers\Controller;
use App\Queries\PanelBarbero;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/** "Mis ganancias": el % del barbero, lo que lleva ganado, lo pendiente por cobrar y sus pagos. */
class GananciasController extends Controller
{
    public function __invoke(Request $request, PanelBarbero $dashboard): Response
    {
        $filters = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = Carbon::createFromFormat('Y-m', $filters['month'] ?? now()->format('Y-m'))->startOfMonth();

        return Inertia::render('Barbero/Ganancias', $dashboard->earnings($request->user()->barber, $month));
    }
}
