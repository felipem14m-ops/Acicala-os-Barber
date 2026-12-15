<?php

namespace App\Http\Controllers\Api\V1\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Requests\DisponibilidadRequest;
use App\Http\Resources\BarberoResource;
use App\Http\Resources\ResenaResource;
use App\Http\Resources\ServicioResource;
use App\Models\Barbero;
use App\Models\Cita;
use App\Models\Servicio;
use App\Services\DisponibilidadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Módulo Catálogo: vitrina de barberos, perfil con portafolio, reseñas y disponibilidad. */
class BarberoController extends Controller
{
    /** ?servicio_id= filtra los barberos que hacen ese servicio. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $barbers = Barbero::active()
            ->with(['user', 'services', 'portfolio' => fn ($q) => $q->limit(3)])
            ->withRating()
            ->when($request->integer('servicio_id'), fn ($q, $id) => $q->whereHas('services', fn ($s) => $s->whereKey($id)))
            ->get();

        return BarberoResource::collection($barbers);
    }

    public function show(Request $request, Barbero $barber): JsonResponse
    {
        // Un barbero inactivo no se muestra (404 para no revelar que existe).
        abort_unless($barber->activo, 404);

        $barber->load('user', 'portfolio', 'services')->loadAvg('reviews', 'rating')->loadCount('reviews');

        return response()->json([
            'data' => BarberoResource::make($barber)->resolve($request),
            'services' => ServicioResource::collection($barber->services->where('activo', true)->values())->resolve($request),
            'reviews' => ResenaResource::collection(
                $barber->reviews()->with('client', 'appointment.service')->limit(12)->get()
            )->resolve($request),
        ]);
    }

    public function reviews(Barbero $barber): AnonymousResourceCollection
    {
        abort_unless($barber->activo, 404);

        return ResenaResource::collection(
            $barber->reviews()->with('client', 'appointment.service')->paginate(20)
        );
    }

    /** Horas libres: ?servicio_id=&date=YYYY-MM-DD[&ignore_appointment_id= al reprogramar]. */
    public function availability(DisponibilidadRequest $request, Barbero $barber, DisponibilidadService $availability): JsonResponse
    {
        $ignore = $request->integer('ignore_appointment_id') ?: null;
        if ($ignore && ! $request->user('sanctum')?->can('update', Cita::find($ignore))) {
            $ignore = null;
        }

        return response()->json([
            'data' => $availability->slotsFor(
                $barber,
                Servicio::findOrFail($request->validated('servicio_id')),
                $request->validated('date'),
                $ignore,
            )->values(),
        ]);
    }
}
