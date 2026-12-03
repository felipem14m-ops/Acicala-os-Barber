<?php

namespace App\Http\Controllers\Api\V1\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\AvailabilityRequest;
use App\Http\Resources\BarberResource;
use App\Http\Resources\ReviewResource;
use App\Http\Resources\ServiceResource;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Módulo Catálogo: vitrina de barberos, perfil con portafolio, reseñas y disponibilidad. */
class BarberController extends Controller
{
    /** ?service_id= filtra los barberos que hacen ese servicio. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $barbers = Barber::active()
            ->with(['user', 'services', 'portfolio' => fn ($q) => $q->limit(3)])
            ->withRating()
            ->when($request->integer('service_id'), fn ($q, $id) => $q->whereHas('services', fn ($s) => $s->whereKey($id)))
            ->get();

        return BarberResource::collection($barbers);
    }

    public function show(Request $request, Barber $barber): JsonResponse
    {
        // Un barbero inactivo no se muestra (404 para no revelar que existe).
        abort_unless($barber->is_active, 404);

        $barber->load('user', 'portfolio', 'services')->loadAvg('reviews', 'rating')->loadCount('reviews');

        return response()->json([
            'data' => BarberResource::make($barber)->resolve($request),
            'services' => ServiceResource::collection($barber->services->where('is_active', true)->values())->resolve($request),
            'reviews' => ReviewResource::collection(
                $barber->reviews()->with('client', 'appointment.service')->limit(12)->get()
            )->resolve($request),
        ]);
    }

    public function reviews(Barber $barber): AnonymousResourceCollection
    {
        abort_unless($barber->is_active, 404);

        return ReviewResource::collection(
            $barber->reviews()->with('client', 'appointment.service')->paginate(20)
        );
    }

    /** Horas libres: ?service_id=&date=YYYY-MM-DD[&ignore_appointment_id= al reprogramar]. */
    public function availability(AvailabilityRequest $request, Barber $barber, AvailabilityService $availability): JsonResponse
    {
        $ignore = $request->integer('ignore_appointment_id') ?: null;
        if ($ignore && ! $request->user('sanctum')?->can('update', Appointment::find($ignore))) {
            $ignore = null;
        }

        return response()->json([
            'data' => $availability->slotsFor(
                $barber,
                Service::findOrFail($request->validated('service_id')),
                $request->validated('date'),
                $ignore,
            )->values(),
        ]);
    }
}
