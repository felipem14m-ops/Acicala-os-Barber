<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\SaveBarber;
use App\Http\Controllers\Controller;
use App\Http\Requests\BarberRequest;
use App\Http\Resources\BarberResource;
use App\Models\Barber;
use App\Services\PayoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Módulo Admin: barberos (cuenta, ficha, servicios que hace y comisión). */
class BarberController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return BarberResource::collection(Barber::with('user', 'services')->withRating()->get());
    }

    public function show(Barber $barber): BarberResource
    {
        return BarberResource::make($barber->load('user', 'services', 'portfolio')->loadAvg('reviews', 'rating')->loadCount('reviews'));
    }

    /** multipart/form-data (POST) si lleva foto. */
    public function store(BarberRequest $request, SaveBarber $saveBarber): JsonResponse
    {
        $barber = $saveBarber->create($request);

        return BarberResource::make($barber->load('user', 'services'))->response()->setStatusCode(201);
    }

    /** POST con multipart si lleva foto (PUT no soporta archivos en PHP). */
    public function update(BarberRequest $request, Barber $barber, SaveBarber $saveBarber): BarberResource
    {
        return BarberResource::make($saveBarber->update($request, $barber)->fresh(['user', 'services']));
    }

    /** Cambiar el % que se queda el barbero (recalcula lo pendiente por pagar). */
    public function commission(Request $request, Barber $barber, PayoutService $payouts): BarberResource
    {
        $data = $request->validate(['commission_rate' => ['required', 'integer', 'min:0', 'max:100']]);
        $payouts->changeCommission($barber, $data['commission_rate']);

        return BarberResource::make($barber->fresh(['user', 'services']));
    }
}
