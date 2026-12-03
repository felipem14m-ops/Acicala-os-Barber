<?php

namespace App\Http\Controllers\Api\V1\Reports;

use App\Http\Controllers\Admin\ReportController as WebReportController;
use App\Http\Requests\Admin\ReportRequest;
use Illuminate\Http\JsonResponse;

/**
 * Módulo Reportes (admin y barbero): el admin ve todo; el barbero solo sus números
 * (lo fuerza ReportRequest). Las descargas PDF/Excel reutilizan las de la web.
 */
class ReportController extends WebReportController
{
    /** ?from=YYYY-MM-DD&to=YYYY-MM-DD[&barber_id= solo admin] */
    public function report(ReportRequest $request): JsonResponse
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
