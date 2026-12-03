<?php

namespace App\Http\Controllers\Barber;

use App\Http\Controllers\Controller;
use App\Queries\BarberDashboard;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/** "Mis ganancias": el % del barbero, lo que lleva ganado, lo pendiente por cobrar y sus pagos. */
class EarningsController extends Controller
{
    public function __invoke(Request $request, BarberDashboard $dashboard): Response
    {
        $filters = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = Carbon::createFromFormat('Y-m', $filters['month'] ?? now()->format('Y-m'))->startOfMonth();

        return Inertia::render('Barber/Earnings', $dashboard->earnings($request->user()->barber, $month));
    }
}
