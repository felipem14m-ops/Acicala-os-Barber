<?php

namespace App\Services;

use App\Enums\MovementReason;
use App\Enums\MovementType;
use App\Models\InventoryMovement;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Único punto que modifica el stock: cada cambio queda registrado como movimiento. */
class InventoryService
{
    /**
     * Registra un movimiento. Las ventas exigen método de pago (y referencia si el
     * método la pide); los demás motivos no llevan datos de pago.
     */
    public function record(Product $product, MovementReason $reason, int $quantity, ?User $user = null, ?int $unitPrice = null, ?string $note = null, ?PaymentMethod $paymentMethod = null, ?string $paymentReference = null): InventoryMovement
    {
        if ($reason === MovementReason::Sale) {
            $this->ensureValidPayment($paymentMethod, $paymentReference);
        } else {
            $paymentMethod = null;
            $paymentReference = null;
        }

        return DB::transaction(function () use ($product, $reason, $quantity, $user, $unitPrice, $note, $paymentMethod, $paymentReference) {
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
                'payment_method_id' => $paymentMethod?->id,
                'payment_method_name' => $paymentMethod?->name,
                'payment_reference' => $paymentReference ?: null,
                'stock_after' => $stockAfter,
                'note' => $note,
            ]);
        });
    }

    private function ensureValidPayment(?PaymentMethod $method, ?string $reference): void
    {
        if (! $method || ! $method->is_active) {
            throw ValidationException::withMessages(['payment_method_id' => 'Elige un método de pago activo.']);
        }

        if ($method->requires_reference && blank($reference)) {
            throw ValidationException::withMessages(['payment_reference' => "{$method->name} requiere el número de referencia o comprobante."]);
        }
    }
}
