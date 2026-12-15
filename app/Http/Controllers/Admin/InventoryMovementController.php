<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MovementReason;
use App\Http\Controllers\Controller;
use App\Http\Requests\InventoryMovementRequest;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class InventoryMovementController extends Controller
{
    public function store(InventoryMovementRequest $request, InventoryService $inventory): RedirectResponse
    {
        $reason = MovementReason::from($request->validated('reason'));

        $inventory->record(
            Product::findOrFail($request->validated('product_id')),
            $reason,
            $request->integer('quantity'),
            $request->user(),
            $request->validated('unit_price'),
            $request->validated('note'),
            PaymentMethod::find($request->validated('payment_method_id')),
            $request->validated('payment_reference'),
        );

        Inertia::flash('success', "{$reason->label()} registrada.");

        return back();
    }
}
