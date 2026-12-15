<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\GuardarBarbero;
use App\Http\Controllers\Controller;
use App\Http\Requests\BarberoRequest;
use App\Http\Resources\BarberoResource;
use App\Models\Barbero;
use App\Services\PagoBarberoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Módulo Admin: barberos (cuenta, ficha, servicios que hace y comisión). */
class BarberoController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return BarberoResource::collection(Barbero::with('user', 'services')->withRating()->get());
    }

    public function show(Barbero $barber): BarberoResource
    {
        return BarberoResource::make($barber->load('user', 'services', 'portfolio')->loadAvg('reviews', 'rating')->loadCount('reviews'));
    }

    /** multipart/form-data (POST) si lleva foto. */
    public function store(BarberoRequest $request, GuardarBarbero $saveBarber): JsonResponse
    {
        $barber = $saveBarber->create($request);

        return BarberoResource::make($barber->load('user', 'services'))->response()->setStatusCode(201);
    }

    /** POST con multipart si lleva foto (PUT no soporta archivos en PHP). */
    public function update(BarberoRequest $request, Barbero $barber, GuardarBarbero $saveBarber): BarberoResource
    {
        return BarberoResource::make($saveBarber->update($request, $barber)->fresh(['user', 'services']));
    }

    /** Cambiar el % que se queda el barbero (recalcula lo pendiente por pagar). */
    public function commission(Request $request, Barbero $barber, PagoBarberoService $payouts): BarberoResource
    {
        $data = $request->validate(['porcentaje_comision' => ['required', 'integer', 'min:0', 'max:100']]);
        $payouts->changeCommission($barber, $data['porcentaje_comision']);

        return BarberoResource::make($barber->fresh(['user', 'services']));
    }
}
