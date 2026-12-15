<?php

/*
| Módulo Notificaciones (todos los roles) y dispositivos para push (FCM)
*/

use App\Http\Controllers\Api\V1\Notificaciones\DispositivoController;
use App\Http\Controllers\Api\V1\Notificaciones\NotificacionController;
use Illuminate\Support\Facades\Route;

Route::prefix('notificaciones')->name('notifications.')->group(function () {
    Route::get('/', [NotificacionController::class, 'index'])->name('index');
    Route::get('/no-leidas', [NotificacionController::class, 'unreadCount'])->name('unread-count');
    Route::patch('/leer-todas', [NotificacionController::class, 'markAllAsRead'])->name('read-all');
    Route::get('/{id}/remitente', [NotificacionController::class, 'actor'])->name('actor');
    Route::patch('/{id}/leer', [NotificacionController::class, 'markAsRead'])->name('read');
});

Route::post('/dispositivos', [DispositivoController::class, 'store'])->name('devices.store');
Route::delete('/dispositivos/{token}', [DispositivoController::class, 'destroy'])->name('devices.destroy');
