<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Queries\PanelAdmin;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PanelController extends Controller
{
    public function __invoke(Request $request, PanelAdmin $dashboard): Response
    {
        // Validar fechas evita errores 500 con valores manipulados en la URL.
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        return Inertia::render('Admin/Panel', $dashboard->build(...PanelAdmin::range($filters)));
    }
}
