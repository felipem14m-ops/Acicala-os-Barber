<?php

namespace App\Http\Controllers\Api\V1\Ventas;

use App\Http\Controllers\Controller;
use App\Http\Resources\MetodoPagoResource;
use App\Models\MetodoPago;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Métodos de pago disponibles para registrar una venta (barbero o admin). */
class MetodoPagoController extends Controller
{
    public function __invoke(): AnonymousResourceCollection
    {
        return MetodoPagoResource::collection(MetodoPago::active()->ordered()->get());
    }
}
