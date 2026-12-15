<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentMethodRequest;
use App\Http\Resources\PaymentMethodResource;
use App\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Módulo Admin: métodos de pago de las ventas (incluye los inactivos y su resumen de ventas). */
class PaymentMethodController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return PaymentMethodResource::collection(PaymentMethod::query()->select('payment_methods.*')->with(['creator:id,name', 'editor:id,name'])->withSalesSummary()->ordered()->get());
    }

    public function show(PaymentMethod $paymentMethod): PaymentMethodResource
    {
        return PaymentMethodResource::make(
            PaymentMethod::query()->select('payment_methods.*')->with(['creator:id,name', 'editor:id,name'])->withSalesSummary()->findOrFail($paymentMethod->id)
        );
    }

    public function store(PaymentMethodRequest $request): JsonResponse
    {
        return PaymentMethodResource::make(PaymentMethod::create($request->validated()))->response()->setStatusCode(201);
    }

    public function update(PaymentMethodRequest $request, PaymentMethod $paymentMethod): PaymentMethodResource
    {
        $paymentMethod->update($request->validated());

        return PaymentMethodResource::make($paymentMethod);
    }

    public function toggle(PaymentMethod $paymentMethod): PaymentMethodResource
    {
        $paymentMethod->update(['is_active' => ! $paymentMethod->is_active]);

        return PaymentMethodResource::make($paymentMethod);
    }

    /** Si ya tiene ventas se desactiva; si no, se elimina. */
    public function destroy(PaymentMethod $paymentMethod): JsonResponse
    {
        $deleted = $paymentMethod->retire();

        return response()->json([
            'message' => $deleted ? 'Método de pago eliminado.' : 'Tiene ventas registradas: se desactivó.',
            'deleted' => $deleted,
        ]);
    }
}
