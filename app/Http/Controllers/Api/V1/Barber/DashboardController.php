<?php

namespace App\Http\Controllers\Api\V1\Barber;

use App\Http\Controllers\Controller;
use App\Queries\BarberDashboard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Módulo Barbero: inicio (estadísticas, próximas citas, por cerrar) y "Mis ganancias". */
class DashboardController extends Controller
{
    public function index(Request $request, BarberDashboard $dashboard): JsonResponse
    {
        return response()->json($dashboard->build($request->user()->barber));
    }

    /** ?month=YYYY-MM (por defecto el mes actual). */
    public function earnings(Request $request, BarberDashboard $dashboard): JsonResponse
    {
        $filters = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = Carbon::createFromFormat('Y-m', $filters['month'] ?? now()->format('Y-m'))->startOfMonth();

        return response()->json($dashboard->earnings($request->user()->barber, $month));
    }
}
