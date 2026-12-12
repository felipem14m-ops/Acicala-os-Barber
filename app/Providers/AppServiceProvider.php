<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Contraseñas (OWASP ASVS / NIST 800-63B): 10+ caracteres, mayúsculas, minúsculas y números,
        // máximo 72 (límite de bcrypt) y, en producción, que no aparezcan en filtraciones conocidas.
        Password::defaults(function () {
            $rule = Password::min(10)->max(72)->letters()->mixedCase()->numbers();

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });

        ResetPassword::toMailUsing(fn (object $notifiable, string $token) => (new MailMessage)
            ->subject('Restablece tu contraseña · '.config('app.name'))
            ->greeting('Hola, '.Str::before($notifiable->name, ' '))
            ->line('Recibimos una solicitud para restablecer la contraseña de tu cuenta.')
            ->action('Crear nueva contraseña', route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()]))
            ->line('El enlace vence en '.config('auth.passwords.users.expire').' minutos y solo se puede usar una vez.')
            ->line('Si no fuiste tú, ignora este correo: tu contraseña no cambiará.')
            ->salutation('— '.config('app.name')));
    }
}
