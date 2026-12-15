<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Queries\PanelAdmin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Módulo Admin: panel general (citas por estado, ingresos, ocupación, citas de hoy). */
class PanelController extends Controller
{
    /** ?from=YYYY-MM-DD&to=YYYY-MM-DD (por defecto el mes actual). */
    public function __invoke(Request $request, PanelAdmin $dashboard): JsonResponse
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        return response()->json($dashboard->build(...PanelAdmin::range($filters)));
    }
}
