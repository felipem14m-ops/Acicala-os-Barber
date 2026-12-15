<?php

/*
| Módulo Cliente: reservas y citas (el dueño de la cita lo valida AppointmentPolicy)
*/

use App\Http\Controllers\Api\V1\Barbero\AgendaController;
use App\Http\Controllers\Api\V1\Cliente\CitaController;
use App\Http\Controllers\Api\V1\Cliente\ResenaController;
use Illuminate\Support\Facades\Route;

Route::prefix('citas')->name('appointments.')->group(function () {
    Route::get('/', [CitaController::class, 'index'])->name('index');
    Route::post('/', [CitaController::class, 'store'])->middleware('throttle:20,1')->name('store');
    Route::get('/{appointment}', [CitaController::class, 'show'])->name('show');
    Route::patch('/{appointment}/reprogramar', [CitaController::class, 'reschedule'])->name('reschedule');
    Route::patch('/{appointment}/cancelar', [CitaController::class, 'cancel'])->name('cancel');
    Route::post('/{appointment}/calificar', [ResenaController::class, 'store'])->middleware('throttle:10,1')->name('review');

    // Barbero asignado o admin (lo valida la policy).
    Route::patch('/{appointment}/estado', [AgendaController::class, 'updateStatus'])->name('status');
});
