<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MetodoPagoRequest;
use App\Models\MetodoPago;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/** Métodos de pago de las ventas (se gestionan desde la pestaña de Productos). */
class MetodoPagoController extends Controller
{
    public function store(MetodoPagoRequest $request): RedirectResponse
    {
        MetodoPago::create($request->validated());

        Inertia::flash('success', 'Método de pago creado.');

        return back();
    }

    public function update(MetodoPagoRequest $request, MetodoPago $paymentMethod): RedirectResponse
    {
        $paymentMethod->update($request->validated());

        Inertia::flash('success', 'Método de pago actualizado.');

        return back();
    }

    /** Activar / desactivar con un clic. */
    public function toggle(MetodoPago $paymentMethod): RedirectResponse
    {
        $paymentMethod->update(['activo' => ! $paymentMethod->activo]);

        Inertia::flash('success', $paymentMethod->activo ? "{$paymentMethod->name} activado." : "{$paymentMethod->name} desactivado.");

        return back();
    }

    /** Si ya tiene ventas se desactiva para no perder el historial; si no, se elimina. */
    public function destroy(MetodoPago $paymentMethod): RedirectResponse
    {
        Inertia::flash('success', $paymentMethod->retire()
            ? 'Método de pago eliminado.'
            : "{$paymentMethod->name} tiene ventas registradas: se desactivó en lugar de eliminarlo.");

        return back();
    }
}
