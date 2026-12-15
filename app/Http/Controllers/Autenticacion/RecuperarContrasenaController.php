<?php

namespace App\Http\Controllers\Autenticacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Autenticacion\RestablecerContrasenaRequest;
use App\Models\Usuario;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Recuperación de contraseña con enlace de un solo uso que vence. */
class RecuperarContrasenaController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Autenticacion/OlvideContrasena');
    }

    /** Siempre responde lo mismo, exista o no el correo (evita descubrir cuentas). */
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $request->validate(['email' => ['required', 'email', 'max:150']]);

        Password::sendResetLink($request->only('email'));

        Inertia::flash('success', 'Si el correo está registrado, te enviamos un enlace para restablecer tu contraseña.');

        return back();
    }

    public function edit(Request $request, string $token): Response
    {
        return Inertia::render('Autenticacion/RestablecerContrasena', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function update(RestablecerContrasenaRequest $request): RedirectResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (Usuario $user, string $password) {
                // Cambiar la contraseña cierra las sesiones "recordarme" de otros dispositivos.
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                $user->tokens()->delete();
                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'El enlace no es válido o ya venció. Solicita uno nuevo.']);
        }

        Inertia::flash('success', 'Tu contraseña se actualizó. Ya puedes ingresar.');

        return redirect()->route('login');
    }
}
