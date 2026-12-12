<?php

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
    });
});
