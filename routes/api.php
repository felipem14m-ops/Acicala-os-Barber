<?php

use App\Http\Controllers\Api\V1\Ventas\MetodoPagoController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.')->group(function () {
    // Públicos
    require __DIR__.'/api/v1/autenticacion.php';
    require __DIR__.'/api/v1/catalogo.php';

    // Autenticados (token válido y cuenta activa)
    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        require __DIR__.'/api/v1/cliente.php';
        require __DIR__.'/api/v1/notificaciones.php';
        require __DIR__.'/api/v1/barbero.php';
        require __DIR__.'/api/v1/admin.php';
        require __DIR__.'/api/v1/reportes.php';

        // Métodos de pago activos para registrar ventas
        Route::get('/metodos-pago', MetodoPagoController::class)->middleware('role:admin,barber')->name('payment-methods.index');
    });
});
