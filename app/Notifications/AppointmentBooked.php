<?php

namespace App\Notifications;

class AppointmentBooked extends AppointmentNotification
{
    protected function title(): string
    {
        return $this->forBarber ? 'Nueva cita agendada' : 'Cita confirmada';
    }

    protected function body(): string
    {
        return $this->forBarber
            ? "{$this->who()} agendó {$this->appointment->service->name} el {$this->when()}."
            : "{$this->appointment->service->name} con {$this->who()} el {$this->when()}.";
    }

    protected function type(): string
    {
        return 'booked';
    }
}
