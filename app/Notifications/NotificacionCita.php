<?php

namespace App\Notifications;

use App\Models\Cita;
use App\Models\Usuario;
use App\Notifications\Canales\CanalFcm;
use App\Notifications\Canales\CanalWhatsApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Base de las notificaciones de citas. Se encolan (ShouldQueue) y salen por:
 * - database: notificaciones internas de la web (campana)
 * - FCM: push a la app Flutter
 * - WhatsApp
 */
abstract class NotificacionCita extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Cita $appointment, public bool $forBarber = false) {}

    abstract protected function title(): string;

    abstract protected function body(): string;

    /** Tipo para el icono de la campana: booked | cancelled | rescheduled | reminder. */
    abstract protected function type(): string;

    public function via(object $notifiable): array
    {
        return ['database', CanalFcm::class, CanalWhatsApp::class];
    }

    /**
     * La campana debe mostrarla al instante: el canal database se envía sin cola
     * (aunque no haya un worker corriendo). Push y WhatsApp siguen encolados.
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'cita_id' => $this->appointment->id,
            // Quién originó el aviso (para mostrar su foto y perfil en la campana).
            'actor_id' => $this->actor()->id,
            'type' => $this->type(),
            'url' => $this->linkFor($notifiable),
            'title' => $this->title(),
            'body' => $this->body(),
            'inicia_en' => $this->appointment->inicia_en->toIso8601String(),
        ];
    }

    public function toFcm(object $notifiable): array
    {
        return [
            'title' => $this->title(),
            'body' => $this->body(),
            'data' => ['cita_id' => (string) $this->appointment->id],
        ];
    }

    public function toWhatsApp(object $notifiable): string
    {
        return "*{$this->title()}*\n{$this->body()}";
    }

    /** A dónde lleva la notificación según quién la recibe. */
    protected function linkFor(object $notifiable): string
    {
        if ($this->forBarber) {
            return route('barber.agenda', ['date' => $this->appointment->inicia_en->toDateString()], false);
        }

        return route('appointments.index', [], false);
    }

    /** La otra parte de la cita: el cliente si avisa al barbero; el barbero si avisa al cliente. */
    protected function actor(): Usuario
    {
        return $this->forBarber ? $this->appointment->client : $this->appointment->barber->user;
    }

    protected function when(): string
    {
        return $this->appointment->inicia_en->locale('es')->isoFormat('dddd D [de] MMMM, h:mm a');
    }

    protected function who(): string
    {
        return $this->forBarber
            ? $this->appointment->client->name
            : $this->appointment->barber->user->name;
    }
}
