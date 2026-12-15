<?php

namespace App\Http\Controllers;

use App\Http\Resources\BarberoResource;
use App\Http\Resources\ResenaResource;
use App\Http\Resources\ServicioResource;
use App\Models\Barbero;
use Inertia\Inertia;
use Inertia\Response;

/** Vitrina pública: barberos en tarjetas y el perfil de cada uno con su portafolio. */
class PerfilBarberoController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Barberos/Listado', [
            'barbers' => BarberoResource::collection(
                Barbero::active()
                    ->with(['user', 'portfolio' => fn ($q) => $q->limit(3)]) // 3 miniaturas por tarjeta
                    ->withRating()->get()
            )->resolve(),
        ]);
    }

    public function show(Barbero $barber): Response
    {
        // Un barbero inactivo no se muestra (404 en lugar de 403 para no revelar que existe).
        abort_unless($barber->activo, 404);

        $barber->load('user', 'portfolio', 'services')->loadAvg('reviews', 'rating')->loadCount('reviews');

        return Inertia::render('Barberos/Detalle', [
            'barber' => BarberoResource::make($barber)->resolve(),
            'services' => ServicioResource::collection($barber->services->where('activo', true)->values())->resolve(),
            'reviews' => ResenaResource::collection(
                $barber->reviews()->with('client', 'appointment.service')->limit(12)->get()
            )->resolve(),
        ]);
    }
}
