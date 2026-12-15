<?php

namespace App\Http\Controllers\Barbero;

use App\Enums\MotivoMovimiento;
use App\Http\Controllers\Controller;
use App\Http\Requests\Barbero\VentaProductoRequest;
use App\Http\Resources\MetodoPagoResource;
use App\Http\Resources\ProductoResource;
use App\Models\MetodoPago;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Services\InventarioService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Punto de venta del barbero: solo puede registrar ventas al precio del catálogo. */
class VentaProductoController extends Controller
{
    public function index(Request $request): Response
    {
        $mySales = MovimientoInventario::query()
            ->where('usuario_id', $request->user()->id)
            ->where('reason', MotivoMovimiento::Sale)
            ->where('created_at', '>=', now()->startOfMonth());

        return Inertia::render('Barbero/Productos', [
            'products' => ProductoResource::collection(
                Producto::with('category:id,name')->where('activo', true)->orderBy('name')->get()
            )->resolve(),
            'sales' => (clone $mySales)->latest('id')->limit(30)->get()->map(fn (MovimientoInventario $m) => [
                'id' => $m->id,
                'date' => $m->created_at->toIso8601String(),
                'code' => $m->codigo_producto,
                'product' => $m->nombre_producto ?? '—',
                'quantity' => $m->quantity,
                'total' => $m->quantity * (int) $m->precio_unitario,
                'payment_method' => $m->nombre_metodo_pago,
                'referencia_pago' => $m->referencia_pago,
            ]),
            'paymentMethods' => MetodoPagoResource::collection(MetodoPago::active()->ordered()->get())->resolve(),
            'month' => $this->totals(clone $mySales),
            'today' => $this->totals((clone $mySales)->where('created_at', '>=', now()->startOfDay())),
        ]);
    }

    /**
     * @return array{sales: int, units: int, revenue: int}
     */
    private function totals(Builder $query): array
    {
        $row = $query->toBase()->selectRaw('COUNT(*) as sales, COALESCE(SUM(quantity), 0) as units, COALESCE(SUM(quantity * precio_unitario), 0) as revenue')->first();

        return ['sales' => (int) $row->sales, 'units' => (int) $row->units, 'revenue' => (int) $row->revenue];
    }

    public function store(VentaProductoRequest $request, InventarioService $inventory): RedirectResponse
    {
        $product = Producto::findOrFail($request->validated('producto_id'));

        $inventory->record(
            $product,
            MotivoMovimiento::Sale,
            $request->integer('quantity'),
            $request->user(),
            note: $request->validated('note'),
            paymentMethod: MetodoPago::findOrFail($request->validated('metodo_pago_id')),
            paymentReference: $request->validated('referencia_pago'),
        );

        Inertia::flash('success', "Venta registrada: {$request->integer('quantity')} × {$product->name}.");

        return back();
    }
}
