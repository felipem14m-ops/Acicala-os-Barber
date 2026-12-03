<?php

namespace App\Http\Controllers;

use App\Http\Resources\BarberResource;
use App\Http\Resources\ReviewResource;
use App\Http\Resources\ServiceResource;
use App\Models\Barber;
use Inertia\Inertia;
use Inertia\Response;

/** Vitrina pública: barberos en tarjetas y el perfil de cada uno con su portafolio. */
class BarberProfileController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Barbers/Index', [
            'barbers' => BarberResource::collection(
                Barber::active()
                    ->with(['user', 'portfolio' => fn ($q) => $q->limit(3)]) // 3 miniaturas por tarjeta
                    ->withRating()->get()
            )->resolve(),
        ]);
    }

    public function show(Barber $barber): Response
    {
        // Un barbero inactivo no se muestra (404 en lugar de 403 para no revelar que existe).
        abort_unless($barber->is_active, 404);

        $barber->load('user', 'portfolio', 'services')->loadAvg('reviews', 'rating')->loadCount('reviews');

        return Inertia::render('Barbers/Show', [
            'barber' => BarberResource::make($barber)->resolve(),
            'services' => ServiceResource::collection($barber->services->where('is_active', true)->values())->resolve(),
            'reviews' => ReviewResource::collection(
                $barber->reviews()->with('client', 'appointment.service')->limit(12)->get()
            )->resolve(),
        ]);
    }
}
