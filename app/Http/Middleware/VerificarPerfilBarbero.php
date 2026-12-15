<?php

namespace App\Http\Middleware;

use App\Actions\AsegurarPerfilBarbero as EnsureBarberProfileAction;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Antes de cualquier pantalla del barbero, se asegura de que tenga su ficha (evita errores 500). */
class VerificarPerfilBarbero
{
    public function __construct(private EnsureBarberProfileAction $ensure) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()) {
            $this->ensure->handle($request->user());
        }

        return $next($request);
    }
}
