<?php

namespace App\Services;

use App\Enums\MovementReason;
use App\Enums\MovementType;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Único punto que modifica el stock: cada cambio queda registrado como movimiento. */
class InventoryService
{
    public function record(Product $product, MovementReason $reason, int $quantity, ?User $user = null, ?int $unitPrice = null, ?string $note = null): InventoryMovement
    {
        return DB::transaction(function () use ($product, $reason, $quantity, $user, $unitPrice, $note) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $type = $reason->type();

            if ($type === MovementType::Out && $quantity > $locked->stock) {
                throw ValidationException::withMessages([
                    'quantity' => "Stock insuficiente: solo hay {$locked->stock} unidades de {$locked->name}.",
                ]);
            }

            $stockAfter = $type === MovementType::In ? $locked->stock + $quantity : $locked->stock - $quantity;
            $locked->forceFill(['stock' => $stockAfter])->save();
            $product->setRawAttributes($locked->getAttributes(), true);

            return $locked->movements()->create([
                'product_code' => $locked->code,
                'product_name' => $locked->name,
                'user_id' => $user?->id,
                'type' => $type,
                'reason' => $reason,
                'quantity' => $quantity,
                'unit_price' => $unitPrice ?? ($reason === MovementReason::Sale ? $locked->price : null),
                'stock_after' => $stockAfter,
                'note' => $note,
            ]);
        });
    }
}
