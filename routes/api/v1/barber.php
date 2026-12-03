<?php

/*
| Módulo Barbero (rol barber; se asegura de que tenga su ficha)
*/

use App\Http\Controllers\Api\V1\Barber\AgendaController;
use App\Http\Controllers\Api\V1\Barber\DashboardController;
use App\Http\Controllers\Api\V1\Barber\ProfileController;
use App\Http\Controllers\Api\V1\Barber\ScheduleController;
use Illuminate\Support\Facades\Route;

Route::middleware(['role:barber', 'barber.profile'])->prefix('barber')->name('barber.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/earnings', [DashboardController::class, 'earnings'])->name('earnings');

    Route::get('/agenda', [AgendaController::class, 'index'])->name('agenda');

    Route::get('/schedule', [ScheduleController::class, 'show'])->name('schedule.show');
    Route::put('/schedule', [ScheduleController::class, 'update'])->name('schedule.update');
    Route::post('/blocked-days', [ScheduleController::class, 'storeBlockedDay'])->name('blocked-days.store');
    Route::delete('/blocked-days/{blockedDay}', [ScheduleController::class, 'destroyBlockedDay'])->name('blocked-days.destroy');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    // POST (no PUT) porque lleva archivos: multipart solo funciona bien con POST.
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/portfolio', [ProfileController::class, 'storePortfolio'])->middleware('throttle:20,1')->name('portfolio.store');
    Route::delete('/portfolio/{item}', [ProfileController::class, 'destroyPortfolio'])->name('portfolio.destroy');
});
