<?php

/*
| Módulo Administrador (rol admin)
*/

use App\Http\Controllers\Api\V1\Admin\BarberController;
use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Http\Controllers\Api\V1\Admin\PaymentController;
use App\Http\Controllers\Api\V1\Admin\PaymentMethodController;
use App\Http\Controllers\Api\V1\Admin\ServiceController;
use App\Http\Controllers\Api\V1\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Servicios
    Route::apiResource('services', ServiceController::class)->except('show');

    // Barberos (POST para actualizar porque puede llevar foto en multipart)
    Route::get('/barbers', [BarberController::class, 'index'])->name('barbers.index');
    Route::post('/barbers', [BarberController::class, 'store'])->name('barbers.store');
    Route::get('/barbers/{barber}', [BarberController::class, 'show'])->name('barbers.show');
    Route::post('/barbers/{barber}', [BarberController::class, 'update'])->name('barbers.update');
    Route::patch('/barbers/{barber}/commission', [BarberController::class, 'commission'])->name('barbers.commission');

    // Usuarios
    Route::apiResource('users', UserController::class);
    Route::patch('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');

    // Pagos a barberos
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments', [PaymentController::class, 'store'])->middleware('throttle:30,1')->name('payments.store');
    Route::delete('/payments/{payout}', [PaymentController::class, 'destroy'])->name('payments.destroy');

    // Métodos de pago de las ventas
    Route::apiResource('payment-methods', PaymentMethodController::class)->parameters(['payment-methods' => 'paymentMethod']);
    Route::patch('/payment-methods/{paymentMethod}/toggle', [PaymentMethodController::class, 'toggle'])->name('payment-methods.toggle');
});
