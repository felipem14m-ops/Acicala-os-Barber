<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentMethodRequest;
use App\Models\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/** Métodos de pago de las ventas (se gestionan desde la pestaña de Productos). */
class PaymentMethodController extends Controller
{
    public function store(PaymentMethodRequest $request): RedirectResponse
    {
        PaymentMethod::create($request->validated());

        Inertia::flash('success', 'Método de pago creado.');

        return back();
    }

    public function update(PaymentMethodRequest $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $paymentMethod->update($request->validated());

        Inertia::flash('success', 'Método de pago actualizado.');

        return back();
    }

    /** Activar / desactivar con un clic. */
    public function toggle(PaymentMethod $paymentMethod): RedirectResponse
    {
        $paymentMethod->update(['is_active' => ! $paymentMethod->is_active]);

        Inertia::flash('success', $paymentMethod->is_active ? "{$paymentMethod->name} activado." : "{$paymentMethod->name} desactivado.");

        return back();
    }

    /** Si ya tiene ventas se desactiva para no perder el historial; si no, se elimina. */
    public function destroy(PaymentMethod $paymentMethod): RedirectResponse
    {
        Inertia::flash('success', $paymentMethod->retire()
            ? 'Método de pago eliminado.'
            : "{$paymentMethod->name} tiene ventas registradas: se desactivó en lugar de eliminarlo.");

        return back();
    }
}
