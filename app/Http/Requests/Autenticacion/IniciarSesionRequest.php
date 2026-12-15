<?php

namespace App\Http\Requests\Autenticacion;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class IniciarSesionRequest extends FormRequest
{
    /** Intentos fallidos permitidos por correo + IP antes de bloquear. */
    public const MAX_ATTEMPTS = 5;

    /** Segundos de bloqueo tras superar los intentos. */
    public const LOCKOUT_SECONDS = 300;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['boolean'],
            'device_name' => ['nullable', 'string', 'max:100'], // API (Flutter)
        ];
    }

    /** Frena ataques de fuerza bruta: bloquea temporalmente ese correo desde esa IP. */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));
        $minutes = (int) ceil(RateLimiter::availableIn($this->throttleKey()) / 60);

        throw ValidationException::withMessages([
            'email' => "Demasiados intentos fallidos. Por seguridad, intenta de nuevo en {$minutes} ".($minutes === 1 ? 'minuto' : 'minutos').'.',
        ]);
    }

    /** Mensaje genérico: nunca revela si el correo existe o si falló la contraseña. */
    public function failed(): never
    {
        RateLimiter::hit($this->throttleKey(), self::LOCKOUT_SECONDS);

        throw ValidationException::withMessages(['email' => 'Correo o contraseña incorrectos.']);
    }

    public function succeeded(): void
    {
        RateLimiter::clear($this->throttleKey());
    }

    private function throttleKey(): string
    {
        return Str::transliterate($this->input('email').'|'.$this->ip());
    }
}
