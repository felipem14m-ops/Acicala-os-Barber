<?php

namespace App\Notifications;

class AppointmentRescheduled extends AppointmentNotification
{
    protected function title(): string
    {
        return 'Cita reprogramada';
    }

    protected function body(): string
    {
        return $this->forBarber
            ? "La cita de {$this->who()} ({$this->appointment->service->name}) quedó para el {$this->when()}."
            : "Tu cita de {$this->appointment->service->name} con {$this->who()} quedó para el {$this->when()}.";
    }

    protected function type(): string
    {
        return 'rescheduled';
    }
}
