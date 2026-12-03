<?php

namespace App\Notifications;

class AppointmentReminder extends AppointmentNotification
{
    protected function title(): string
    {
        return 'Recordatorio de cita';
    }

    protected function body(): string
    {
        return "Te esperamos: {$this->appointment->service->name} con {$this->who()} el {$this->when()}.";
    }

    protected function type(): string
    {
        return 'reminder';
    }
}
