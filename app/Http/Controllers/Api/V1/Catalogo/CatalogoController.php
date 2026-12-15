<?php

namespace App\Http\Controllers\Api\V1\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Resources\BarberoResource;
use App\Http\Resources\ServicioResource;
use App\Models\Barbero;
use App\Models\Servicio;
use Illuminate\Http\JsonResponse;

/** Módulo Catálogo: pantalla de inicio y reglas de negocio que la app necesita conocer. */
class CatalogoController extends Controller
{
    /** Inicio de la app: servicios y barberos destacados (con 3 fotos de portafolio). */
    public function home(): JsonResponse
    {
        return response()->json([
            'services' => ServicioResource::collection(Servicio::active()->orderBy('price')->get())->resolve(),
            'barbers' => BarberoResource::collection(
                Barbero::active()->with(['user', 'portfolio' => fn ($q) => $q->limit(3)])->withRating()->get()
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
