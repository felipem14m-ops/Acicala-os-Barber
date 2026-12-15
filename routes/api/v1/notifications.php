<?php

/*
| Módulo Notificaciones (todos los roles) y dispositivos para push (FCM)
*/

use App\Http\Controllers\Api\V1\Notifications\DeviceController;
use App\Http\Controllers\Api\V1\Notifications\NotificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::get('/unread-count', [NotificationController::class, 'unreadCount'])->name('unread-count');
    Route::patch('/read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
    Route::get('/{id}/actor', [NotificationController::class, 'actor'])->name('actor');
    Route::patch('/{id}/read', [NotificationController::class, 'markAsRead'])->name('read');
});

Route::post('/devices', [DeviceController::class, 'store'])->name('devices.store');
Route::delete('/devices/{token}', [DeviceController::class, 'destroy'])->name('devices.destroy');
