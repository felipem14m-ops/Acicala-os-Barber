<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\User;

/**
 * Aviso interno para los administradores cuando se agenda, cancela o reprograma
 * una cita. Solo va a la campana (canal database), sin push ni WhatsApp.
 */
class AdminAppointmentActivity extends AppointmentNotification
{
    public function __construct(Appointment $appointment, public string $event = 'booked')
    {
        parent::__construct($appointment);
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    protected function type(): string
    {
        return $this->event;
    }

    protected function title(): string
    {
        return match ($this->event) {
            'cancelled' => 'Reserva cancelada',
            'rescheduled' => 'Reserva reprogramada',
            default => 'Nueva reserva',
        };
    }

    protected function body(): string
    {
        $a = $this->appointment;

        return "{$a->client->name} con {$a->barber->user->name} · {$a->service->name} · {$this->when()}.";
    }

    /** Para el administrador, quien origina la actividad es el cliente. */
    protected function actor(): User
    {
        return $this->appointment->client;
    }

    protected function linkFor(object $notifiable): string
    {
        return route('admin.dashboard', [], false);
    }
}
