<?php

namespace App\Http\Controllers\Api\V1\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServicioResource;
use App\Models\Servicio;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Módulo Catálogo: servicios activos. */
class ServicioController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return ServicioResource::collection(Servicio::active()->orderBy('name')->get());
    }

    public function show(Servicio $service): ServicioResource
    {
        abort_unless($service->activo, 404);

        return ServicioResource::make($service);
    }
}
