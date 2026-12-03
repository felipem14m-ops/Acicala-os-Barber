<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Exceptions\BookingException;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\User;
use App\Notifications\AdminAppointmentActivity;
use App\Notifications\AppointmentBooked;
use App\Notifications\AppointmentCancelled;
use App\Notifications\AppointmentRescheduled;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Reglas de negocio de las reservas. Toda creación / cambio de citas pasa por aquí
 * (web y API), así las reglas viven en un solo lugar.
 */
class BookingService
{
    public function __construct(private AvailabilityService $availability) {}

    public function book(User $client, Barber $barber, Service $service, Carbon $start, ?string $notes = null): Appointment
    {
        // No se puede reservar con un barbero o servicio desactivado (aunque se envíe su id a mano).
        if (! $barber->is_active || ! $service->is_active) {
            throw BookingException::because('Ese barbero o servicio no está disponible.', 'barber_id');
        }

        if (! $barber->services()->whereKey($service->id)->exists()) {
            throw BookingException::because('Este barbero no ofrece el servicio elegido.', 'service_id');
        }

        $appointment = DB::transaction(function () use ($client, $barber, $service, $start, $notes) {
            // Bloquea al barbero para serializar reservas simultáneas: si dos clientes
            // piden la misma hora a la vez, el segundo espera y luego ve la hora ocupada.
            Barber::whereKey($barber->id)->lockForUpdate()->first();

            if (! $this->availability->isSlotAvailable($barber, $service, $start)) {
                throw BookingException::because('Ese horario ya no está disponible. Elige otro.');
            }

            // Un cliente no puede tener dos citas que se crucen (aunque sean con barberos distintos).
            $end = $start->copy()->addMinutes($service->duration_minutes);
            if ($client->appointments()->blocking()->overlapping($start, $end)->exists()) {
                throw BookingException::because('Ya tienes otra cita a esa hora.');
            }

            return Appointment::create([
                'client_id' => $client->id,
                'barber_id' => $barber->id,
                'service_id' => $service->id,
                'starts_at' => $start,
                'ends_at' => $start->copy()->addMinutes($service->duration_minutes),
                'status' => AppointmentStatus::Confirmed,
                'price' => $service->price,
                'notes' => $notes,
            ]);
        });

        $appointment->load('client', 'barber.user', 'service');
        $client->notify(new AppointmentBooked($appointment));
        $barber->user->notify(new AppointmentBooked($appointment, forBarber: true));
        $this->notifyAdmins($appointment, 'booked');

        return $appointment;
    }

    public function reschedule(Appointment $appointment, Carbon $start, User $by): Appointment
    {
        $this->ensureClientCanModify($appointment, $by);

        DB::transaction(function () use ($appointment, $start) {
            Barber::whereKey($appointment->barber_id)->lockForUpdate()->first();

            if (! $this->availability->isSlotAvailable($appointment->barber, $appointment->service, $start, $appointment->id)) {
                throw BookingException::because('Ese horario ya no está disponible. Elige otro.');
            }

            $appointment->update([
                'starts_at' => $start,
                'ends_at' => $start->copy()->addMinutes($appointment->service->duration_minutes),
                'reminders_sent' => null,
            ]);
        });

        $appointment->load('client', 'barber.user', 'service');
        $appointment->client->notify(new AppointmentRescheduled($appointment));
        $appointment->barber->user->notify(new AppointmentRescheduled($appointment, forBarber: true));
        $this->notifyAdmins($appointment, 'rescheduled');

        return $appointment;
    }

    public function cancel(Appointment $appointment, User $by, ?string $reason = null): Appointment
    {
        $this->ensureClientCanModify($appointment, $by);

        $appointment->update([
            'status' => AppointmentStatus::Cancelled,
            'cancelled_at' => now(),
            'cancelled_by' => $by->id,
            'cancellation_reason' => $reason,
        ]);

        $appointment->load('client', 'barber.user', 'service');
        if ($by->id === $appointment->client_id) {
            $appointment->barber->user->notify(new AppointmentCancelled($appointment, forBarber: true));
        } else {
            $appointment->client->notify(new AppointmentCancelled($appointment));
        }
        $this->notifyAdmins($appointment, 'cancelled');

        return $appointment;
    }

    /** Barbero/admin marcan atendida o no asistió. */
    public function markStatus(Appointment $appointment, AppointmentStatus $status): Appointment
    {
        if (! in_array($status, [AppointmentStatus::Completed, AppointmentStatus::NoShow, AppointmentStatus::Confirmed], true)) {
            throw BookingException::because('Estado no permitido.', 'status');
        }

        if ($appointment->status === AppointmentStatus::Cancelled) {
            throw BookingException::because('La cita está cancelada.', 'status');
        }

        // No se puede marcar atendida / no asistió una cita que todavía no ha empezado.
        if ($status !== AppointmentStatus::Confirmed && $appointment->starts_at->isFuture()) {
            throw BookingException::because('Solo puedes marcarla cuando llegue la hora de la cita.', 'status');
        }

        // Si ya se le pagó al barbero, la cita queda cerrada (se anula el pago para corregirla).
        if ($appointment->payout_id) {
            throw BookingException::because('Esta cita ya fue liquidada al barbero; no se puede cambiar.', 'status');
        }

        $appointment->loadMissing('barber');
        $appointment->update([
            'status' => $status,
            // La parte del barbero se congela al marcarla atendida.
            'barber_share' => $status === AppointmentStatus::Completed ? $appointment->barber->shareOf($appointment->price) : null,
        ]);

        return $appointment;
    }

    private function ensureClientCanModify(Appointment $appointment, User $by): void
    {
        if (! $appointment->status->isActive()) {
            throw BookingException::because('La cita ya no se puede modificar.', 'status');
        }

        // El plazo de cancelación aplica a clientes; barbero y admin pueden siempre.
        if ($by->isClient() && ! $appointment->isWithinCancellationWindow()) {
            $hours = config('barberia.cancellation_limit_hours');
            throw BookingException::because("Solo puedes cancelar o reprogramar hasta {$hours} horas antes de la cita.", 'status');
        }
    }

    /** Avisa en la campana a los administradores activos (sin el que hizo el cambio). */
    private function notifyAdmins(Appointment $appointment, string $event): void
    {
        $admins = User::query()->where('role', UserRole::Admin)->where('is_active', true)
            ->when(auth()->id(), fn ($q, $id) => $q->whereKeyNot($id))
            ->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new AdminAppointmentActivity($appointment, $event));
        }
    }
}
