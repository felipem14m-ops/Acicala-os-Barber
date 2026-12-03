<?php

/*
| Módulo Cliente: reservas y citas (el dueño de la cita lo valida AppointmentPolicy)
*/

use App\Http\Controllers\Api\V1\Barber\AgendaController;
use App\Http\Controllers\Api\V1\Client\AppointmentController;
use App\Http\Controllers\Api\V1\Client\ReviewController;
use Illuminate\Support\Facades\Route;

Route::prefix('appointments')->name('appointments.')->group(function () {
    Route::get('/', [AppointmentController::class, 'index'])->name('index');
    Route::post('/', [AppointmentController::class, 'store'])->middleware('throttle:20,1')->name('store');
    Route::get('/{appointment}', [AppointmentController::class, 'show'])->name('show');
    Route::patch('/{appointment}/reschedule', [AppointmentController::class, 'reschedule'])->name('reschedule');
    Route::patch('/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('cancel');
    Route::post('/{appointment}/review', [ReviewController::class, 'store'])->middleware('throttle:10,1')->name('review');

    // Barbero asignado o admin (lo valida la policy).
    Route::patch('/{appointment}/status', [AgendaController::class, 'updateStatus'])->name('status');
});
