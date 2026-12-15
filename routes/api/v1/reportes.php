<?php

/*
| Módulo Reportes (admin: todo · barbero: solo lo suyo, lo fuerza ReportRequest)
*/

use App\Http\Controllers\Api\V1\Reportes\ReporteController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin,barber')->prefix('reportes')->name('reports.')->group(function () {
    Route::get('/', [ReporteController::class, 'report'])->name('index');
    Route::get('/pdf', [ReporteController::class, 'pdf'])->middleware('throttle:20,1')->name('pdf');
    Route::get('/excel', [ReporteController::class, 'excel'])->middleware('throttle:20,1')->name('excel');
});
