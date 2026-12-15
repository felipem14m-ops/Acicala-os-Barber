<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\User;
use App\Notifications\Channels\FcmChannel;
use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Base de las notificaciones de citas. Se encolan (ShouldQueue) y salen por:
 * - database: notificaciones internas de la web (campana)
 * - FCM: push a la app Flutter
 * - WhatsApp
 */
abstract class AppointmentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Appointment $appointment, public bool $forBarber = false) {}

    abstract protected function title(): string;

    abstract protected function body(): string;

    /** Tipo para el icono de la campana: booked | cancelled | rescheduled | reminder. */
    abstract protected function type(): string;

    public function via(object $notifiable): array
    {
        return ['database', FcmChannel::class, WhatsAppChannel::class];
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
            'appointment_id' => $this->appointment->id,
            // Quién originó el aviso (para mostrar su foto y perfil en la campana).
            'actor_id' => $this->actor()->id,
            'type' => $this->type(),
            'url' => $this->linkFor($notifiable),
            'title' => $this->title(),
            'body' => $this->body(),
            'starts_at' => $this->appointment->starts_at->toIso8601String(),
        ];
    }

    public function toFcm(object $notifiable): array
    {
        return [
            'title' => $this->title(),
            'body' => $this->body(),
            'data' => ['appointment_id' => (string) $this->appointment->id],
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
            return route('barber.agenda', ['date' => $this->appointment->starts_at->toDateString()], false);
        }

        return route('appointments.index', [], false);
    }

    /** La otra parte de la cita: el cliente si avisa al barbero; el barbero si avisa al cliente. */
    protected function actor(): User
    {
        return $this->forBarber ? $this->appointment->client : $this->appointment->barber->user;
    }

    protected function when(): string
    {
        return $this->appointment->starts_at->locale('es')->isoFormat('dddd D [de] MMMM, h:mm a');
    }

    protected function who(): string
    {
        return $this->forBarber
            ? $this->appointment->client->name
            : $this->appointment->barber->user->name;
    }
}
