<?php

namespace App\Http\Controllers\Barber;

use App\Enums\MovementReason;
use App\Http\Controllers\Controller;
use App\Http\Requests\Barber\ProductSaleRequest;
use App\Http\Resources\PaymentMethodResource;
use App\Http\Resources\ProductResource;
use App\Models\InventoryMovement;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Punto de venta del barbero: solo puede registrar ventas al precio del catálogo. */
class ProductSaleController extends Controller
{
    public function index(Request $request): Response
    {
        $mySales = InventoryMovement::query()
            ->where('user_id', $request->user()->id)
            ->where('reason', MovementReason::Sale)
            ->where('created_at', '>=', now()->startOfMonth());

        return Inertia::render('Barber/Products', [
            'products' => ProductResource::collection(
                Product::with('category:id,name')->where('is_active', true)->orderBy('name')->get()
            )->resolve(),
            'sales' => (clone $mySales)->latest('id')->limit(30)->get()->map(fn (InventoryMovement $m) => [
                'id' => $m->id,
                'date' => $m->created_at->toIso8601String(),
                'code' => $m->product_code,
                'product' => $m->product_name ?? '—',
                'quantity' => $m->quantity,
                'total' => $m->quantity * (int) $m->unit_price,
                'payment_method' => $m->payment_method_name,
                'payment_reference' => $m->payment_reference,
            ]),
            'paymentMethods' => PaymentMethodResource::collection(PaymentMethod::active()->ordered()->get())->resolve(),
            'month' => $this->totals(clone $mySales),
            'today' => $this->totals((clone $mySales)->where('created_at', '>=', now()->startOfDay())),
        ]);
    }

    /**
     * @return array{sales: int, units: int, revenue: int}
     */
    private function totals(Builder $query): array
    {
        $row = $query->toBase()->selectRaw('COUNT(*) as sales, COALESCE(SUM(quantity), 0) as units, COALESCE(SUM(quantity * unit_price), 0) as revenue')->first();

        return ['sales' => (int) $row->sales, 'units' => (int) $row->units, 'revenue' => (int) $row->revenue];
    }

    public function store(ProductSaleRequest $request, InventoryService $inventory): RedirectResponse
    {
        $product = Product::findOrFail($request->validated('product_id'));

        $inventory->record(
            $product,
            MovementReason::Sale,
            $request->integer('quantity'),
            $request->user(),
            note: $request->validated('note'),
            paymentMethod: PaymentMethod::findOrFail($request->validated('payment_method_id')),
            paymentReference: $request->validated('payment_reference'),
        );

        Inertia::flash('success', "Venta registrada: {$request->integer('quantity')} × {$product->name}.");

        return back();
    }
}
