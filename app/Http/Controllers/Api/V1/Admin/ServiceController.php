<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Módulo Admin: catálogo de servicios (incluye los inactivos). */
class ServiceController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return ServiceResource::collection(Service::orderBy('name')->get());
    }

    public function store(ServiceRequest $request): JsonResponse
    {
        return ServiceResource::make(Service::create($request->validated()))->response()->setStatusCode(201);
    }

    public function update(ServiceRequest $request, Service $service): ServiceResource
    {
        $service->update($request->validated());

        return ServiceResource::make($service);
    }

    /** Si ya tiene citas se desactiva (conserva el historial); si no, se elimina. */
    public function destroy(Service $service): JsonResponse
    {
        $service->retire();

        return response()->json(['message' => 'Servicio retirado.']);
    }
}
