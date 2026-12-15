<?php

use App\Http\Controllers\Autenticacion\AutenticacionController;
use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\VerificarPerfilBarbero;
use App\Http\Middleware\VerificarRolUsuario;
use App\Http\Middleware\VerificarUsuarioActivo;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);
        $middleware->append(CabecerasSeguridad::class);
        $middleware->alias([
            'role' => VerificarRolUsuario::class,
            'barber.profile' => VerificarPerfilBarbero::class,
            'active' => VerificarUsuarioActivo::class,
        ]);
        $middleware->redirectUsersTo(fn ($request) => AutenticacionController::homeFor($request->user()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
