<?php

namespace App\Services;

use App\Enums\MotivoMovimiento;
use App\Enums\TipoMovimiento;
use App\Models\MetodoPago;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Único punto que modifica el stock: cada cambio queda registrado como movimiento. */
class InventarioService
{
    /**
     * Registra un movimiento. Las ventas exigen método de pago (y referencia si el
     * método la pide); los demás motivos no llevan datos de pago.
     */
    public function record(Producto $product, MotivoMovimiento $reason, int $quantity, ?Usuario $user = null, ?int $unitPrice = null, ?string $note = null, ?MetodoPago $paymentMethod = null, ?string $paymentReference = null): MovimientoInventario
    {
        if ($reason === MotivoMovimiento::Sale) {
            $this->ensureValidPayment($paymentMethod, $paymentReference);
        } else {
            $paymentMethod = null;
            $paymentReference = null;
        }

        return DB::transaction(function () use ($product, $reason, $quantity, $user, $unitPrice, $note, $paymentMethod, $paymentReference) {
            $locked = Producto::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $type = $reason->type();

            if ($type === TipoMovimiento::Out && $quantity > $locked->stock) {
                throw ValidationException::withMessages([
                    'quantity' => "Stock insuficiente: solo hay {$locked->stock} unidades de {$locked->name}.",
                ]);
            }

            $stockAfter = $type === TipoMovimiento::In ? $locked->stock + $quantity : $locked->stock - $quantity;
            $locked->forceFill(['stock' => $stockAfter])->save();
            $product->setRawAttributes($locked->getAttributes(), true);

            return $locked->movements()->create([
                'codigo_producto' => $locked->code,
                'nombre_producto' => $locked->name,
                'usuario_id' => $user?->id,
                'type' => $type,
                'reason' => $reason,
                'quantity' => $quantity,
                'precio_unitario' => $unitPrice ?? ($reason === MotivoMovimiento::Sale ? $locked->price : null),
                'metodo_pago_id' => $paymentMethod?->id,
                'nombre_metodo_pago' => $paymentMethod?->name,
                'referencia_pago' => $paymentReference ?: null,
                'stock_final' => $stockAfter,
                'note' => $note,
            ]);
        });
    }

    private function ensureValidPayment(?MetodoPago $method, ?string $reference): void
    {
        if (! $method || ! $method->activo) {
            throw ValidationException::withMessages(['metodo_pago_id' => 'Elige un método de pago activo.']);
        }

        if ($method->requiere_referencia && blank($reference)) {
            throw ValidationException::withMessages(['referencia_pago' => "{$method->name} requiere el número de referencia o comprobante."]);
        }
    }
}
