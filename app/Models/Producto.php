<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends Model
{
    protected $table = 'productos';

    use HasFactory;

    /** El stock no es asignable: solo cambia mediante movimientos de inventario. */
    protected $fillable = ['categoria_producto_id', 'name', 'description', 'ruta_foto', 'price', 'cost', 'stock_minimo', 'activo'];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'cost' => 'integer',
            'stock' => 'integer',
            'stock_minimo' => 'integer',
            'activo' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Producto $product): void {
            $product->forceFill(['code' => self::codeFor($product->id)])->saveQuietly();
        });
    }

    public static function codeFor(int $id): string
    {
        return 'PRD-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CategoriaProducto::class, 'categoria_producto_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class);
    }

    public function isLowStock(): bool
    {
        return $this->stock <= $this->stock_minimo;
    }
}
