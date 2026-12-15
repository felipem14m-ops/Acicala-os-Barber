<?php

/*
| Módulo Auth / Cuenta
| Login y registro devuelven { token, user }. El token va en "Authorization: Bearer".
*/

use App\Http\Controllers\Api\V1\Autenticacion\AutenticacionController;
use App\Http\Controllers\Api\V1\Autenticacion\CuentaController;
use Illuminate\Support\Facades\Route;

Route::prefix('autenticacion')->name('auth.')->group(function () {
    Route::post('/registro', [AutenticacionController::class, 'register'])->middleware('throttle:5,1')->name('register');
    Route::post('/iniciar-sesion', [AutenticacionController::class, 'login'])->middleware('throttle:10,1')->name('login');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('/cerrar-sesion', [AutenticacionController::class, 'logout'])->name('logout');
        Route::post('/cerrar-sesiones', [AutenticacionController::class, 'logoutAll'])->name('logout-all');
    });
});

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::get('/yo', [AutenticacionController::class, 'me'])->name('me');

    Route::prefix('cuenta')->name('account.')->group(function () {
        Route::get('/', [CuentaController::class, 'show'])->name('show');
        Route::put('/', [CuentaController::class, 'update'])->name('update');
        Route::post('/foto', [CuentaController::class, 'updatePhoto'])->middleware('throttle:20,1')->name('photo');
        Route::delete('/foto', [CuentaController::class, 'destroyPhoto'])->name('photo.destroy');
    });
});
