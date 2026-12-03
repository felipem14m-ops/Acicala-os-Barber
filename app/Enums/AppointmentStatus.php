<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    /** Estados que ocupan la agenda del barbero. */
    public static function blocking(): array
    {
        return [self::Pending->value, self::Confirmed->value];
    }

    public function isActive(): bool
    {
        return in_array($this->value, self::blocking(), true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Confirmed => 'Confirmada',
            self::Completed => 'Atendida',
            self::Cancelled => 'Cancelada',
            self::NoShow => 'No asistió',
        };
    }
}
