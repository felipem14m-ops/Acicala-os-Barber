<?php

/*
| Módulo Catálogo (público, sin token)
*/

use App\Http\Controllers\Api\V1\Catalog\BarberController;
use App\Http\Controllers\Api\V1\Catalog\CatalogController;
use App\Http\Controllers\Api\V1\Catalog\ServiceController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/home', [CatalogController::class, 'home'])->name('home');
    Route::get('/config', [CatalogController::class, 'config'])->name('config');

    Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
    Route::get('/services/{service}', [ServiceController::class, 'show'])->name('services.show');

    Route::get('/barbers', [BarberController::class, 'index'])->name('barbers.index');
    Route::get('/barbers/{barber}', [BarberController::class, 'show'])->name('barbers.show');
    Route::get('/barbers/{barber}/reviews', [BarberController::class, 'reviews'])->name('barbers.reviews');
    Route::get('/barbers/{barber}/availability', [BarberController::class, 'availability'])->name('barbers.availability');
});
