<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Push a la app Flutter vía Firebase Cloud Messaging.
 * Esqueleto: cuando exista el proyecto Firebase, instalar kreait/laravel-firebase
 * (o llamar a la API HTTP v1) y enviar a cada token de $notifiable->routeNotificationForFcm().
 */
class FcmChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        $tokens = $notifiable->routeNotificationFor('fcm', $notification);
        if (empty($tokens) || ! method_exists($notification, 'toFcm')) {
            return;
        }

        $payload = $notification->toFcm($notifiable);

        if (! config('barberia.fcm.enabled')) {
            Log::info('[FCM simulado] '.count($tokens).' dispositivo(s)', $payload);

            return;
        }

        // TODO: enviar $payload a cada token con el SDK de Firebase.
    }
}
