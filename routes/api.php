<?php

use App\Http\Controllers\Api\V1\Sales\PaymentMethodController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.')->group(function () {
    // Públicos
    require __DIR__.'/api/v1/auth.php';
    require __DIR__.'/api/v1/catalog.php';

    // Autenticados (token válido y cuenta activa)
    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        require __DIR__.'/api/v1/client.php';
        require __DIR__.'/api/v1/notifications.php';
        require __DIR__.'/api/v1/barber.php';
        require __DIR__.'/api/v1/admin.php';
        require __DIR__.'/api/v1/reports.php';

        // Métodos de pago activos para registrar ventas
        Route::get('/payment-methods', PaymentMethodController::class)->middleware('role:admin,barber')->name('payment-methods.index');
    });
});
