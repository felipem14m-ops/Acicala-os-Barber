<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/** Rechaza contraseñas que contienen el nombre o el usuario del correo (fáciles de adivinar). */
class PasswordDoesNotContainPersonalData implements ValidationRule
{
    public function __construct(private ?string $name, private ?string $email) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $password = Str::lower(Str::ascii((string) $value));
        $parts = collect(preg_split('/[\s._\-+]+/', Str::lower(Str::ascii(($this->name ?? '').' '.Str::before((string) $this->email, '@')))))
            ->filter(fn (string $part) => mb_strlen($part) >= 4);

        if ($parts->contains(fn (string $part) => str_contains($password, $part))) {
            $fail('La contraseña no puede contener tu nombre ni tu correo.');
        }
    }
}
