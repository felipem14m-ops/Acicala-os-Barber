<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si el admin desactiva una cuenta, su sesión abierta (web) o su token (app)
 * dejan de funcionar en la siguiente petición.
 */
class VerificarUsuarioActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->activo) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Tu cuenta está desactivada. Comunícate con la barbería.'], 403);
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Tu cuenta está desactivada. Comunícate con la barbería.']);
        }

        return $next($request);
    }
}
