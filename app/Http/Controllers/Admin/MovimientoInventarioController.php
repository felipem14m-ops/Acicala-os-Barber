<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MotivoMovimiento;
use App\Http\Controllers\Controller;
use App\Http\Requests\MovimientoInventarioRequest;
use App\Models\MetodoPago;
use App\Models\Producto;
use App\Services\InventarioService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class MovimientoInventarioController extends Controller
{
    public function store(MovimientoInventarioRequest $request, InventarioService $inventory): RedirectResponse
    {
        $reason = MotivoMovimiento::from($request->validated('reason'));

        $inventory->record(
            Producto::findOrFail($request->validated('producto_id')),
            $reason,
            $request->integer('quantity'),
            $request->user(),
            $request->validated('precio_unitario'),
            $request->validated('note'),
            MetodoPago::find($request->validated('metodo_pago_id')),
            $request->validated('referencia_pago'),
        );

        Inertia::flash('success', "{$reason->label()} registrada.");

        return back();
    }
}
