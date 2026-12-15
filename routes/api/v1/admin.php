<?php

/*
| Módulo Administrador (rol admin)
*/

use App\Http\Controllers\Api\V1\Admin\BarberoController;
use App\Http\Controllers\Api\V1\Admin\MetodoPagoController;
use App\Http\Controllers\Api\V1\Admin\PagoController;
use App\Http\Controllers\Api\V1\Admin\PanelController;
use App\Http\Controllers\Api\V1\Admin\ServicioController;
use App\Http\Controllers\Api\V1\Admin\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/panel', PanelController::class)->name('dashboard');

    // Servicios
    Route::apiResource('servicios', ServicioController::class)->parameters(['servicios' => 'service'])->names('services')->except('show');

    // Barberos (POST para actualizar porque puede llevar foto en multipart)
    Route::get('/barberos', [BarberoController::class, 'index'])->name('barbers.index');
    Route::post('/barberos', [BarberoController::class, 'store'])->name('barbers.store');
    Route::get('/barberos/{barber}', [BarberoController::class, 'show'])->name('barbers.show');
    Route::post('/barberos/{barber}', [BarberoController::class, 'update'])->name('barbers.update');
    Route::patch('/barberos/{barber}/comision', [BarberoController::class, 'commission'])->name('barbers.commission');

    // Usuarios
    Route::apiResource('usuarios', UsuarioController::class)->parameters(['usuarios' => 'user'])->names('users');
    Route::patch('/usuarios/{user}/estado', [UsuarioController::class, 'toggle'])->name('users.toggle');

    // Pagos a barberos
    Route::get('/pagos', [PagoController::class, 'index'])->name('payments.index');
    Route::post('/pagos', [PagoController::class, 'store'])->middleware('throttle:30,1')->name('payments.store');
    Route::delete('/pagos/{payout}', [PagoController::class, 'destroy'])->name('payments.destroy');

    // Métodos de pago de las ventas
    Route::apiResource('metodos-pago', MetodoPagoController::class)->parameters(['metodos-pago' => 'paymentMethod'])->names('payment-methods');
    Route::patch('/metodos-pago/{paymentMethod}/estado', [MetodoPagoController::class, 'toggle'])->name('payment-methods.toggle');
});
