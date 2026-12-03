<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

/** Error de negocio al reservar: se presenta como error de validación (422 / errores de formulario). */
class BookingException extends ValidationException
{
    public static function because(string $message, string $field = 'starts_at'): static
    {
        return static::withMessages([$field => $message]);
    }
}
