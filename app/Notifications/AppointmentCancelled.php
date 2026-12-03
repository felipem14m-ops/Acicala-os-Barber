<?php

namespace App\Notifications;

class AppointmentCancelled extends AppointmentNotification
{
    protected function title(): string
    {
        return 'Cita cancelada';
    }

    protected function body(): string
    {
        return $this->forBarber
            ? "{$this->who()} canceló su cita de {$this->appointment->service->name} del {$this->when()}."
            : "Se canceló tu cita de {$this->appointment->service->name} con {$this->who()} del {$this->when()}.";
    }

    protected function type(): string
    {
        return 'cancelled';
    }
}
