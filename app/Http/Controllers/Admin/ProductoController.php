<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MotivoMovimiento;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductoRequest;
use App\Http\Resources\MetodoPagoResource;
use App\Http\Resources\ProductoResource;
use App\Models\CategoriaProducto;
use App\Models\MetodoPago;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Services\AlmacenImagenes;
use App\Services\InventarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProductoController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Productos', [
            'categories' => CategoriaProducto::withCount('products')->orderBy('name')->get(['id', 'name', 'description', 'activo']),
            'products' => ProductoResource::collection(Producto::with('category:id,name')->orderBy('name')->get())->resolve(),
            'movements' => MovimientoInventario::with('user:id,name')->latest('id')->limit(100)->get()
                ->map(fn (MovimientoInventario $m) => [
                    'id' => $m->id,
                    'date' => $m->created_at->toIso8601String(),
                    'product' => "{$m->codigo_producto} · {$m->nombre_producto}".($m->producto_id ? '' : ' (eliminado)'),
                    'type' => $m->type->value,
                    'type_label' => $m->type->label(),
                    'reason' => $m->reason->label(),
                    'quantity' => $m->quantity,
                    'precio_unitario' => $m->precio_unitario,
                    'stock_final' => $m->stock_final,
                    'note' => $m->note,
                    'payment_method' => $m->nombre_metodo_pago,
                    'referencia_pago' => $m->referencia_pago,
                    'user' => $m->user?->name,
                ]),
            'reasons' => MotivoMovimiento::options(),
            'paymentMethods' => MetodoPagoResource::collection(
                MetodoPago::query()->select('metodos_pago.*')->with(['creator:id,name', 'editor:id,name'])->withSalesSummary()->ordered()->get()
            )->resolve(),
        ]);
    }

    public function store(ProductoRequest $request, AlmacenImagenes $images, InventarioService $inventory): RedirectResponse
    {
        $photoPath = $images->store($request->file('photo'), 'products');

        DB::transaction(function () use ($request, $photoPath, $inventory) {
            $product = Producto::create([...$request->safe()->except(['photo', 'initial_stock']), 'ruta_foto' => $photoPath]);

            if ($request->integer('initial_stock') > 0) {
                $inventory->record($product, MotivoMovimiento::Initial, $request->integer('initial_stock'), $request->user());
            }
        });

        Inertia::flash('success', 'Producto creado.');

        return back();
    }

    public function update(ProductoRequest $request, Producto $product, AlmacenImagenes $images): RedirectResponse
    {
        $data = $request->safe()->except('photo');

        if ($request->hasFile('photo')) {
            $data['ruta_foto'] = $images->replace($product->ruta_foto, $request->file('photo'), 'products');
        }

        $product->update($data);

        Inertia::flash('success', 'Producto actualizado.');

        return back();
    }

    /** Solo sin stock; el historial de movimientos se conserva con la copia del código y nombre. */
    public function destroy(Producto $product, AlmacenImagenes $images): RedirectResponse
    {
        if ($product->stock > 0) {
            Inertia::flash('error', "No se puede eliminar {$product->name}: aún tiene {$product->stock} unidades en stock.");

            return back();
        }

        $product->delete();
        $images->delete($product->ruta_foto);

        Inertia::flash('success', "Producto {$product->code} eliminado.");

        return back();
    }
}
