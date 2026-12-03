<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Envía mensajes por WhatsApp Cloud API (Meta).
 * Mientras WHATSAPP_ENABLED=false solo deja el mensaje en el log.
 * Nota: fuera de la ventana de 24 h Meta exige plantillas aprobadas; ajustar toWhatsApp() a template cuando se configure.
 */
class WhatsAppChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        $to = $notifiable->routeNotificationFor('whatsApp', $notification);
        if (! $to || ! method_exists($notification, 'toWhatsApp')) {
            return;
        }

        $text = $notification->toWhatsApp($notifiable);
        $config = config('barberia.whatsapp');

        if (! $config['enabled']) {
            Log::info('[WhatsApp simulado] '.$to.': '.$text);

            return;
        }

        Http::withToken($config['token'])
            ->post("https://graph.facebook.com/v21.0/{$config['phone_number_id']}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => preg_replace('/\D/', '', $to),
                'type' => 'text',
                'text' => ['body' => $text],
            ])->throw();
    }
}
