<?php

/*
| Módulo Reportes (admin: todo · barbero: solo lo suyo, lo fuerza ReportRequest)
*/

use App\Http\Controllers\Api\V1\Reports\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin,barber')->prefix('reports')->name('reports.')->group(function () {
    Route::get('/', [ReportController::class, 'report'])->name('index');
    Route::get('/pdf', [ReportController::class, 'pdf'])->middleware('throttle:20,1')->name('pdf');
    Route::get('/excel', [ReportController::class, 'excel'])->middleware('throttle:20,1')->name('excel');
});
