<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentMethodResource;
use App\Models\PaymentMethod;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Métodos de pago disponibles para registrar una venta (barbero o admin). */
class PaymentMethodController extends Controller
{
    public function __invoke(): AnonymousResourceCollection
    {
        return PaymentMethodResource::collection(PaymentMethod::active()->ordered()->get());
    }
}
