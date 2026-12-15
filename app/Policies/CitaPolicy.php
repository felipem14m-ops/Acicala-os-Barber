<?php

namespace App\Policies;

use App\Models\Cita;
use App\Models\Usuario;

class CitaPolicy
{
    /** El admin puede todo, excepto calificar (eso es solo del cliente que fue atendido). */
    public function before(Usuario $user, string $ability): ?bool
    {
        return $user->isAdmin() && $ability !== 'review' ? true : null;
    }

    public function view(Usuario $user, Cita $appointment): bool
    {
        return $this->isOwner($user, $appointment) || $this->isAssignedBarber($user, $appointment);
    }

    public function create(Usuario $user): bool
    {
        return $user->isClient();
    }

    /** Cancelar o reprogramar (el plazo lo valida BookingService). */
    public function update(Usuario $user, Cita $appointment): bool
    {
        return $this->isOwner($user, $appointment) || $this->isAssignedBarber($user, $appointment);
    }

    /** Marcar atendida / no asistió. */
    public function markStatus(Usuario $user, Cita $appointment): bool
    {
        return $this->isAssignedBarber($user, $appointment);
    }

    /** Calificar: solo el cliente dueño, con la cita atendida y sin calificación previa. */
    public function review(Usuario $user, Cita $appointment): bool
    {
        return $user->isClient() && $this->isOwner($user, $appointment) && $appointment->canBeReviewed();
    }

    private function isOwner(Usuario $user, Cita $appointment): bool
    {
        return $appointment->cliente_id === $user->id;
    }

    private function isAssignedBarber(Usuario $user, Cita $appointment): bool
    {
        return $user->isBarber() && $user->barber?->id === $appointment->barbero_id;
    }
}
