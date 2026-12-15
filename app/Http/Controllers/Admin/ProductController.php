<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MovementReason;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\PaymentMethodResource;
use App\Http\Resources\ProductResource;
use App\Models\InventoryMovement;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\ImageStorage;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Products', [
            'categories' => ProductCategory::withCount('products')->orderBy('name')->get(['id', 'name', 'description', 'is_active']),
            'products' => ProductResource::collection(Product::with('category:id,name')->orderBy('name')->get())->resolve(),
            'movements' => InventoryMovement::with('user:id,name')->latest('id')->limit(100)->get()
                ->map(fn (InventoryMovement $m) => [
                    'id' => $m->id,
                    'date' => $m->created_at->toIso8601String(),
                    'product' => "{$m->product_code} · {$m->product_name}".($m->product_id ? '' : ' (eliminado)'),
                    'type' => $m->type->value,
                    'type_label' => $m->type->label(),
                    'reason' => $m->reason->label(),
                    'quantity' => $m->quantity,
                    'unit_price' => $m->unit_price,
                    'stock_after' => $m->stock_after,
                    'note' => $m->note,
                    'payment_method' => $m->payment_method_name,
                    'payment_reference' => $m->payment_reference,
                    'user' => $m->user?->name,
                ]),
            'reasons' => MovementReason::options(),
            'paymentMethods' => PaymentMethodResource::collection(
                PaymentMethod::query()->select('payment_methods.*')->with(['creator:id,name', 'editor:id,name'])->withSalesSummary()->ordered()->get()
            )->resolve(),
        ]);
    }

    public function store(ProductRequest $request, ImageStorage $images, InventoryService $inventory): RedirectResponse
    {
        $photoPath = $images->store($request->file('photo'), 'products');

        DB::transaction(function () use ($request, $photoPath, $inventory) {
            $product = Product::create([...$request->safe()->except(['photo', 'initial_stock']), 'photo_path' => $photoPath]);

            if ($request->integer('initial_stock') > 0) {
                $inventory->record($product, MovementReason::Initial, $request->integer('initial_stock'), $request->user());
            }
        });

        Inertia::flash('success', 'Producto creado.');

        return back();
    }

    public function update(ProductRequest $request, Product $product, ImageStorage $images): RedirectResponse
    {
        $data = $request->safe()->except('photo');

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $images->replace($product->photo_path, $request->file('photo'), 'products');
        }

        $product->update($data);

        Inertia::flash('success', 'Producto actualizado.');

        return back();
    }

    /** Solo sin stock; el historial de movimientos se conserva con la copia del código y nombre. */
    public function destroy(Product $product, ImageStorage $images): RedirectResponse
    {
        if ($product->stock > 0) {
            Inertia::flash('error', "No se puede eliminar {$product->name}: aún tiene {$product->stock} unidades en stock.");

            return back();
        }

        $product->delete();
        $images->delete($product->photo_path);

        Inertia::flash('success', "Producto {$product->code} eliminado.");

        return back();
    }
}
