<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    /** El admin puede todo, excepto calificar (eso es solo del cliente que fue atendido). */
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() && $ability !== 'review' ? true : null;
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $this->isOwner($user, $appointment) || $this->isAssignedBarber($user, $appointment);
    }

    public function create(User $user): bool
    {
        return $user->isClient();
    }

    /** Cancelar o reprogramar (el plazo lo valida BookingService). */
    public function update(User $user, Appointment $appointment): bool
    {
        return $this->isOwner($user, $appointment) || $this->isAssignedBarber($user, $appointment);
    }

    /** Marcar atendida / no asistió. */
    public function markStatus(User $user, Appointment $appointment): bool
    {
        return $this->isAssignedBarber($user, $appointment);
    }

    /** Calificar: solo el cliente dueño, con la cita atendida y sin calificación previa. */
    public function review(User $user, Appointment $appointment): bool
    {
        return $user->isClient() && $this->isOwner($user, $appointment) && $appointment->canBeReviewed();
    }

    private function isOwner(User $user, Appointment $appointment): bool
    {
        return $appointment->client_id === $user->id;
    }

    private function isAssignedBarber(User $user, Appointment $appointment): bool
    {
        return $user->isBarber() && $user->barber?->id === $appointment->barber_id;
    }
}
