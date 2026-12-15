<?php

namespace App\Enums;

enum RolUsuario: string
{
    case Client = 'client';
    case Barber = 'barber';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Client => 'Cliente',
            self::Barber => 'Barbero',
            self::Admin => 'Administrador',
        };
    }
}
