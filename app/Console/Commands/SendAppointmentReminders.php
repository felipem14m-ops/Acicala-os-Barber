<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Notifications\AppointmentReminder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('appointments:send-reminders')]
#[Description('Envía recordatorios de citas próximas (24 h y 1 h antes, configurable en config/barberia.php)')]
class SendAppointmentReminders extends Command
{
    public function handle(): int
    {
        $sent = 0;

        foreach (config('barberia.reminders') as $minutesBefore) {
            Appointment::query()
                ->blocking()
                ->whereBetween('starts_at', [now(), now()->addMinutes($minutesBefore)])
                ->with('client', 'barber.user', 'service')
                ->each(function (Appointment $appointment) use ($minutesBefore, &$sent) {
                    $already = $appointment->reminders_sent ?? [];
                    if (in_array($minutesBefore, $already, true)) {
                        return;
                    }
                    $appointment->client->notify(new AppointmentReminder($appointment));
                    $appointment->update(['reminders_sent' => [...$already, $minutesBefore]]);
                    $sent++;
                });
        }

        $this->info("Recordatorios enviados: {$sent}");

        return self::SUCCESS;
    }
}
