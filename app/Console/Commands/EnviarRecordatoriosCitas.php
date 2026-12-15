<?php

namespace App\Console\Commands;

use App\Models\Cita;
use App\Notifications\RecordatorioCita;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('appointments:send-reminders')]
#[Description('Envía recordatorios de citas próximas (24 h y 1 h antes, configurable en config/barberia.php)')]
class EnviarRecordatoriosCitas extends Command
{
    public function handle(): int
    {
        $sent = 0;

        foreach (config('barberia.reminders') as $minutesBefore) {
            Cita::query()
                ->blocking()
                ->whereBetween('inicia_en', [now(), now()->addMinutes($minutesBefore)])
                ->with('client', 'barber.user', 'service')
                ->each(function (Cita $appointment) use ($minutesBefore, &$sent) {
                    $already = $appointment->recordatorios_enviados ?? [];
                    if (in_array($minutesBefore, $already, true)) {
                        return;
                    }
                    $appointment->client->notify(new RecordatorioCita($appointment));
                    $appointment->update(['recordatorios_enviados' => [...$already, $minutesBefore]]);
                    $sent++;
                });
        }

        $this->info("Recordatorios enviados: {$sent}");

        return self::SUCCESS;
    }
}
