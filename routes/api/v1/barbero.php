<?php

/*
| Módulo Barbero (rol barber; se asegura de que tenga su ficha)
*/

use App\Http\Controllers\Api\V1\Barbero\AgendaController;
use App\Http\Controllers\Api\V1\Barbero\HorarioController;
use App\Http\Controllers\Api\V1\Barbero\PanelController;
use App\Http\Controllers\Api\V1\Barbero\PerfilController;
use Illuminate\Support\Facades\Route;

Route::middleware(['role:barber', 'barber.profile'])->prefix('barbero')->name('barber.')->group(function () {
    Route::get('/panel', [PanelController::class, 'index'])->name('dashboard');
    Route::get('/ganancias', [PanelController::class, 'earnings'])->name('earnings');

    Route::get('/agenda', [AgendaController::class, 'index'])->name('agenda');

    Route::get('/horario', [HorarioController::class, 'show'])->name('schedule.show');
    Route::put('/horario', [HorarioController::class, 'update'])->name('schedule.update');
    Route::post('/dias-bloqueados', [HorarioController::class, 'storeBlockedDay'])->name('blocked-days.store');
    Route::delete('/dias-bloqueados/{blockedDay}', [HorarioController::class, 'destroyBlockedDay'])->name('blocked-days.destroy');

    Route::get('/perfil', [PerfilController::class, 'show'])->name('profile.show');
    // POST (no PUT) porque lleva archivos: multipart solo funciona bien con POST.
    Route::post('/perfil', [PerfilController::class, 'update'])->name('profile.update');
    Route::post('/portafolio', [PerfilController::class, 'storePortfolio'])->middleware('throttle:20,1')->name('portfolio.store');
    Route::delete('/portafolio/{item}', [PerfilController::class, 'destroyPortfolio'])->name('portfolio.destroy');
});
