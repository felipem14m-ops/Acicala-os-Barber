<?php

/*
| Módulo Catálogo (público, sin token)
*/

use App\Http\Controllers\Api\V1\Catalogo\BarberoController;
use App\Http\Controllers\Api\V1\Catalogo\CatalogoController;
use App\Http\Controllers\Api\V1\Catalogo\ServicioController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/inicio', [CatalogoController::class, 'home'])->name('home');
    Route::get('/configuracion', [CatalogoController::class, 'config'])->name('config');

    Route::get('/servicios', [ServicioController::class, 'index'])->name('services.index');
    Route::get('/servicios/{service}', [ServicioController::class, 'show'])->name('services.show');

    Route::get('/barberos', [BarberoController::class, 'index'])->name('barbers.index');
    Route::get('/barberos/{barber}', [BarberoController::class, 'show'])->name('barbers.show');
    Route::get('/barberos/{barber}/resenas', [BarberoController::class, 'reviews'])->name('barbers.reviews');
    Route::get('/barberos/{barber}/disponibilidad', [BarberoController::class, 'availability'])->name('barbers.availability');
});
