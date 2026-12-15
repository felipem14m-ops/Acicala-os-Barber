<?php

namespace App\Services;

use App\Enums\EstadoCita;
use App\Enums\RolUsuario;
use App\Exceptions\ReservaException;
use App\Models\Barbero;
use App\Models\Cita;
use App\Models\Servicio;
use App\Models\Usuario;
use App\Notifications\ActividadCitaAdmin;
use App\Notifications\CitaAgendada;
use App\Notifications\CitaCancelada;
use App\Notifications\CitaReprogramada;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Reglas de negocio de las reservas. Toda creación / cambio de citas pasa por aquí
 * (web y API), así las reglas viven en un solo lugar.
 */
class ReservaService
{
    public function __construct(private DisponibilidadService $availability) {}

    public function book(Usuario $client, Barbero $barber, Servicio $service, Carbon $start, ?string $notes = null): Cita
    {
        // No se puede reservar con un barbero o servicio desactivado (aunque se envíe su id a mano).
        if (! $barber->activo || ! $service->activo) {
            throw ReservaException::because('Ese barbero o servicio no está disponible.', 'barbero_id');
        }

        if (! $barber->services()->whereKey($service->id)->exists()) {
            throw ReservaException::because('Este barbero no ofrece el servicio elegido.', 'servicio_id');
        }

        $appointment = DB::transaction(function () use ($client, $barber, $service, $start, $notes) {
            // Bloquea al barbero para serializar reservas simultáneas: si dos clientes
            // piden la misma hora a la vez, el segundo espera y luego ve la hora ocupada.
            Barbero::whereKey($barber->id)->lockForUpdate()->first();

            if (! $this->availability->isSlotAvailable($barber, $service, $start)) {
                throw ReservaException::because('Ese horario ya no está disponible. Elige otro.');
            }

            // Un cliente no puede tener dos citas que se crucen (aunque sean con barberos distintos).
            $end = $start->copy()->addMinutes($service->duracion_minutos);
            if ($client->appointments()->blocking()->overlapping($start, $end)->exists()) {
                throw ReservaException::because('Ya tienes otra cita a esa hora.');
            }

            return Cita::create([
                'cliente_id' => $client->id,
                'barbero_id' => $barber->id,
                'servicio_id' => $service->id,
                'inicia_en' => $start,
                'termina_en' => $start->copy()->addMinutes($service->duracion_minutos),
                'status' => EstadoCita::Confirmed,
                'price' => $service->price,
                'notes' => $notes,
            ]);
        });

        $appointment->load('client', 'barber.user', 'service');
        $client->notify(new CitaAgendada($appointment));
        $barber->user->notify(new CitaAgendada($appointment, forBarber: true));
        $this->notifyAdmins($appointment, 'booked');

        return $appointment;
    }

    public function reschedule(Cita $appointment, Carbon $start, Usuario $by): Cita
    {
        $this->ensureClientCanModify($appointment, $by);

        DB::transaction(function () use ($appointment, $start) {
            Barbero::whereKey($appointment->barbero_id)->lockForUpdate()->first();

            if (! $this->availability->isSlotAvailable($appointment->barber, $appointment->service, $start, $appointment->id)) {
                throw ReservaException::because('Ese horario ya no está disponible. Elige otro.');
            }

            $appointment->update([
                'inicia_en' => $start,
                'termina_en' => $start->copy()->addMinutes($appointment->service->duracion_minutos),
                'recordatorios_enviados' => null,
            ]);
        });

        $appointment->load('client', 'barber.user', 'service');
        $appointment->client->notify(new CitaReprogramada($appointment));
        $appointment->barber->user->notify(new CitaReprogramada($appointment, forBarber: true));
        $this->notifyAdmins($appointment, 'rescheduled');

        return $appointment;
    }

    public function cancel(Cita $appointment, Usuario $by, ?string $reason = null): Cita
    {
        $this->ensureClientCanModify($appointment, $by);

        $appointment->update([
            'status' => EstadoCita::Cancelled,
            'cancelada_en' => now(),
            'cancelada_por' => $by->id,
            'motivo_cancelacion' => $reason,
        ]);

        $appointment->load('client', 'barber.user', 'service');
        if ($by->id === $appointment->cliente_id) {
            $appointment->barber->user->notify(new CitaCancelada($appointment, forBarber: true));
        } else {
            $appointment->client->notify(new CitaCancelada($appointment));
        }
        $this->notifyAdmins($appointment, 'cancelled');

        return $appointment;
    }

    /** Barbero/admin marcan atendida o no asistió. */
    public function markStatus(Cita $appointment, EstadoCita $status): Cita
    {
        if (! in_array($status, [EstadoCita::Completed, EstadoCita::NoShow, EstadoCita::Confirmed], true)) {
            throw ReservaException::because('Estado no permitido.', 'status');
        }

        if ($appointment->status === EstadoCita::Cancelled) {
            throw ReservaException::because('La cita está cancelada.', 'status');
        }

        // No se puede marcar atendida / no asistió una cita que todavía no ha empezado.
        if ($status !== EstadoCita::Confirmed && $appointment->inicia_en->isFuture()) {
            throw ReservaException::because('Solo puedes marcarla cuando llegue la hora de la cita.', 'status');
        }

        // Si ya se le pagó al barbero, la cita queda cerrada (se anula el pago para corregirla).
        if ($appointment->pago_barbero_id) {
            throw ReservaException::because('Esta cita ya fue liquidada al barbero; no se puede cambiar.', 'status');
        }

        $appointment->loadMissing('barber');
        $appointment->update([
            'status' => $status,
            // La parte del barbero se congela al marcarla atendida.
            'parte_barbero' => $status === EstadoCita::Completed ? $appointment->barber->shareOf($appointment->price) : null,
        ]);

        return $appointment;
    }

    private function ensureClientCanModify(Cita $appointment, Usuario $by): void
    {
        if (! $appointment->status->isActive()) {
            throw ReservaException::because('La cita ya no se puede modificar.', 'status');
        }

        // El plazo de cancelación aplica a clientes; barbero y admin pueden siempre.
        if ($by->isClient() && ! $appointment->isWithinCancellationWindow()) {
            $hours = config('barberia.cancellation_limit_hours');
            throw ReservaException::because("Solo puedes cancelar o reprogramar hasta {$hours} horas antes de la cita.", 'status');
        }
    }

    /** Avisa en la campana a los administradores activos (sin el que hizo el cambio). */
    private function notifyAdmins(Cita $appointment, string $event): void
    {
        $admins = Usuario::query()->where('role', RolUsuario::Admin)->where('activo', true)
            ->when(auth()->id(), fn ($q, $id) => $q->whereKeyNot($id))
            ->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new ActividadCitaAdmin($appointment, $event));
        }
    }
}
