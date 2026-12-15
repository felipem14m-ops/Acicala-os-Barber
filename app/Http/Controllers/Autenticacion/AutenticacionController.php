<?php

namespace App\Http\Controllers\Autenticacion;

use App\Enums\RolUsuario;
use App\Http\Controllers\Controller;
use App\Http\Requests\Autenticacion\IniciarSesionRequest;
use App\Http\Requests\Autenticacion\RegistroRequest;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AutenticacionController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('Autenticacion/IniciarSesion');
    }

    public function login(IniciarSesionRequest $request): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            $request->failed();
        }

        $request->succeeded();

        if (! $request->user()->activo) {
            Auth::guard('web')->logout();
            throw ValidationException::withMessages(['email' => 'Tu cuenta está desactivada. Comunícate con la barbería.']);
        }

        $request->session()->regenerate();

        // Siempre al panel principal de su rol (sin volver a la página que intentaba abrir).
        $request->session()->forget('url.intended');

        return redirect(self::homeFor($request->user()));
    }

    public function showRegister(): Response
    {
        return Inertia::render('Autenticacion/Registro');
    }

    public function register(RegistroRequest $request): RedirectResponse
    {
        $user = Usuario::create([...$request->safe()->only('name', 'email', 'phone', 'password'), 'role' => RolUsuario::Client]);
        $user->forceFill(['consentimiento_datos_en' => now()])->save();

        Auth::login($user);
        $request->session()->regenerate();

        Inertia::flash('success', '¡Bienvenido! Ya puedes reservar tu cita.');

        return redirect()->route('booking.create');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public static function homeFor(Usuario $user): string
    {
        return match ($user->role) {
            RolUsuario::Admin => route('admin.dashboard'),
            RolUsuario::Barber => route('barber.dashboard'),
            RolUsuario::Client => route('appointments.index'),
        };
    }
}
