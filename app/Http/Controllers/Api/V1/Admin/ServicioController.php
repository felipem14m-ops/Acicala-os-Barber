<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServicioRequest;
use App\Http\Resources\ServicioResource;
use App\Models\Servicio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Módulo Admin: catálogo de servicios (incluye los inactivos). */
class ServicioController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return ServicioResource::collection(Servicio::orderBy('name')->get());
    }

    public function store(ServicioRequest $request): JsonResponse
    {
        return ServicioResource::make(Servicio::create($request->validated()))->response()->setStatusCode(201);
    }

    public function update(ServicioRequest $request, Servicio $service): ServicioResource
    {
        $service->update($request->validated());

        return ServicioResource::make($service);
    }

    /** Si ya tiene citas se desactiva (conserva el historial); si no, se elimina. */
    public function destroy(Servicio $service): JsonResponse
    {
        $service->retire();

        return response()->json(['message' => 'Servicio retirado.']);
    }
}
