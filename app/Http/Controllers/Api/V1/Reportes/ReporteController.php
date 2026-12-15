<?php

namespace App\Http\Controllers\Api\V1\Reportes;

use App\Http\Controllers\Admin\ReporteController as WebReportController;
use App\Http\Requests\Admin\ReporteRequest;
use Illuminate\Http\JsonResponse;

/**
 * Módulo Reportes (admin y barbero): el admin ve todo; el barbero solo sus números
 * (lo fuerza ReporteRequest). Las descargas PDF/Excel reutilizan las de la web.
 */
class ReporteController extends WebReportController
{
    /** ?from=YYYY-MM-DD&to=YYYY-MM-DD[&barbero_id= solo admin] */
    public function report(ReporteRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $isAdmin = $request->user()->isAdmin();

        return response()->json([
            'scope' => $isAdmin ? 'admin' : 'barber',
            'filters' => $this->presentFilters($filters),
            'barbers' => $isAdmin ? $this->barberOptions() : [],
            'report' => $this->reports->build($filters),
        ]);
    }
}
