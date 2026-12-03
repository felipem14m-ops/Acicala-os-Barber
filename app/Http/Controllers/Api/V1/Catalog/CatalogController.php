<?php

namespace App\Http\Controllers\Api\V1\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\BarberResource;
use App\Http\Resources\ServiceResource;
use App\Models\Barber;
use App\Models\Service;
use Illuminate\Http\JsonResponse;

/** Módulo Catálogo: pantalla de inicio y reglas de negocio que la app necesita conocer. */
class CatalogController extends Controller
{
    /** Inicio de la app: servicios y barberos destacados (con 3 fotos de portafolio). */
    public function home(): JsonResponse
    {
        return response()->json([
            'services' => ServiceResource::collection(Service::active()->orderBy('price')->get())->resolve(),
            'barbers' => BarberResource::collection(
                Barber::active()->with(['user', 'portfolio' => fn ($q) => $q->limit(3)])->withRating()->get()
            )->resolve(),
        ]);
    }

    /** Parámetros de la barbería para validar en la app antes de llamar al servidor. */
    public function config(): JsonResponse
    {
        return response()->json([
            'app_name' => config('app.name'),
            'timezone' => config('app.timezone'),
            'cancellation_limit_hours' => config('barberia.cancellation_limit_hours'),
            'booking_horizon_days' => config('barberia.booking_horizon_days'),
            'min_booking_notice_minutes' => config('barberia.min_booking_notice_minutes'),
            'slot_interval' => config('barberia.slot_interval'),
        ]);
    }
}
