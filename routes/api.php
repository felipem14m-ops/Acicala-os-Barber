<?php

/*
|--------------------------------------------------------------------------
| API REST v1 (app Flutter "Acicalaos Barber") — tokens Sanctum
|--------------------------------------------------------------------------
| Base:    /api/v1
| Headers: Accept: application/json · Authorization: Bearer <token>
| Usa los mismos servicios (BookingService, AvailabilityService, PayoutService…) que la web.
|
| Módulos (routes/api/v1):
|   auth.php           Autenticación y "Mi perfil"            (público + autenticado)
|   catalog.php        Inicio, servicios, barberos, horarios  (público)
|   client.php         Reservas, citas y calificaciones       (autenticado)
|   notifications.php  Bandeja interna y dispositivos FCM     (autenticado)
|   barber.php         Panel, agenda, horario, perfil, pagos  (rol barbero)
|   admin.php          Panel, servicios, barberos, usuarios…  (rol admin)
|   reports.php        Reportes JSON / PDF / Excel            (admin y barbero)
*/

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
