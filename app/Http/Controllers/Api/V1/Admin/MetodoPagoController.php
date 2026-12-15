<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MetodoPagoRequest;
use App\Http\Resources\MetodoPagoResource;
use App\Models\MetodoPago;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Módulo Admin: métodos de pago de las ventas (incluye los inactivos y su resumen de ventas). */
class MetodoPagoController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return MetodoPagoResource::collection(MetodoPago::query()->select('metodos_pago.*')->with(['creator:id,name', 'editor:id,name'])->withSalesSummary()->ordered()->get());
    }

    public function show(MetodoPago $paymentMethod): MetodoPagoResource
    {
        return MetodoPagoResource::make(
            MetodoPago::query()->select('metodos_pago.*')->with(['creator:id,name', 'editor:id,name'])->withSalesSummary()->findOrFail($paymentMethod->id)
        );
    }

    public function store(MetodoPagoRequest $request): JsonResponse
    {
        return MetodoPagoResource::make(MetodoPago::create($request->validated()))->response()->setStatusCode(201);
    }

    public function update(MetodoPagoRequest $request, MetodoPago $paymentMethod): MetodoPagoResource
    {
        $paymentMethod->update($request->validated());

        return MetodoPagoResource::make($paymentMethod);
    }

    public function toggle(MetodoPago $paymentMethod): MetodoPagoResource
    {
        $paymentMethod->update(['activo' => ! $paymentMethod->activo]);

        return MetodoPagoResource::make($paymentMethod);
    }

    /** Si ya tiene ventas se desactiva; si no, se elimina. */
    public function destroy(MetodoPago $paymentMethod): JsonResponse
    {
        $deleted = $paymentMethod->retire();

        return response()->json([
            'message' => $deleted ? 'Método de pago eliminado.' : 'Tiene ventas registradas: se desactivó.',
            'deleted' => $deleted,
        ]);
    }
}
