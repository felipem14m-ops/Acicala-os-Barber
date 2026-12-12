<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            $request->failed();
        }

        $request->succeeded();

        if (! $request->user()->is_active) {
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
        return Inertia::render('Auth/Register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = User::create([...$request->safe()->only('name', 'email', 'phone', 'password'), 'role' => UserRole::Client]);
        $user->forceFill(['data_consent_at' => now()])->save();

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

    public static function homeFor(User $user): string
    {
        return match ($user->role) {
            UserRole::Admin => route('admin.dashboard'),
            UserRole::Barber => route('barber.dashboard'),
            UserRole::Client => route('appointments.index'),
        };
    }
}
