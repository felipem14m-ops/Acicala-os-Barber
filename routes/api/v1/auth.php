<?php

/*
| Módulo Auth / Cuenta
| Login y registro devuelven { token, user }. El token va en "Authorization: Bearer".
*/

use App\Http\Controllers\Api\V1\Auth\AccountController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('/logout-all', [AuthController::class, 'logoutAll'])->name('logout-all');
    });
});

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::get('/me', [AuthController::class, 'me'])->name('me');

    Route::prefix('account')->name('account.')->group(function () {
        Route::get('/', [AccountController::class, 'show'])->name('show');
        Route::put('/', [AccountController::class, 'update'])->name('update');
        Route::post('/photo', [AccountController::class, 'updatePhoto'])->middleware('throttle:20,1')->name('photo');
        Route::delete('/photo', [AccountController::class, 'destroyPhoto'])->name('photo.destroy');
    });
});
