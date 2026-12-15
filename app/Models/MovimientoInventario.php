<?php

namespace App\Models;

use App\Enums\MotivoMovimiento;
use App\Enums\TipoMovimiento;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoInventario extends Model
{
    protected $table = 'movimientos_inventario';

    protected $fillable = ['producto_id', 'codigo_producto', 'nombre_producto', 'usuario_id', 'type', 'reason', 'quantity', 'precio_unitario', 'metodo_pago_id', 'nombre_metodo_pago', 'referencia_pago', 'stock_final', 'note'];

    protected function casts(): array
    {
        return [
            'type' => TipoMovimiento::class,
            'reason' => MotivoMovimiento::class,
            'quantity' => 'integer',
            'precio_unitario' => 'integer',
            'stock_final' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(MetodoPago::class, 'metodo_pago_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
