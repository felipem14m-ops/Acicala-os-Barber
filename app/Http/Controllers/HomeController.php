<?php

namespace App\Http\Controllers;

use App\Http\Resources\BarberResource;
use App\Http\Resources\ServiceResource;
use App\Models\Barber;
use App\Models\Service;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Home', [
            'services' => ServiceResource::collection(Service::active()->orderBy('price')->get())->resolve(),
            'barbers' => BarberResource::collection(Barber::active()
                ->with(['user', 'portfolio' => fn ($q) => $q->limit(3)]) // 3 miniaturas por tarjeta
                ->withRating()->get())->resolve(),
        ]);
    }
}
