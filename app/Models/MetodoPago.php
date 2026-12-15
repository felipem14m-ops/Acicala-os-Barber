<?php

namespace App\Models;

use Database\Factories\MetodoPagoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Método con el que se paga una venta (efectivo, Nequi, tarjeta...). */
class MetodoPago extends Model
{
    protected $table = 'metodos_pago';

    /** @use HasFactory<MetodoPagoFactory> */
    use HasFactory;

    protected $fillable = ['name', 'description', 'es_efectivo', 'requiere_referencia', 'activo', 'orden'];

    protected $attributes = ['activo' => true, 'es_efectivo' => false, 'requiere_referencia' => false, 'orden' => 0];

    protected function casts(): array
    {
        return [
            'es_efectivo' => 'boolean',
            'requiere_referencia' => 'boolean',
            'activo' => 'boolean',
            'orden' => 'integer',
        ];
    }

    /**
     * Trazabilidad: registra automáticamente quién crea y quién modifica el método.
     */
    protected static function booted(): void
    {
        static::creating(function (self $method) {
            $method->creado_por ??= auth()->id();
            $method->actualizado_por ??= auth()->id();
        });
        static::updating(fn (self $method) => $method->actualizado_por = auth()->id() ?? $method->actualizado_por);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creado_por');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'actualizado_por');
    }

    /** Ventas pagadas con este método. */
    public function sales(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('orden')->orderBy('name');
    }

    /** Agrega cantidad de ventas (sales_count) y su valor total (sales_total). */
    public function scopeWithSalesSummary(Builder $query): Builder
    {
        return $query->withCount('sales')->addSelect([
            'sales_total' => MovimientoInventario::query()
                ->selectRaw('COALESCE(SUM(quantity * precio_unitario), 0)')
                ->whereColumn('metodo_pago_id', 'metodos_pago.id'),
        ]);
    }

    /** Con ventas se desactiva (conserva el historial); sin ventas se elimina. Devuelve true si se eliminó. */
    public function retire(): bool
    {
        if ($this->sales()->exists()) {
            $this->update(['activo' => false]);

            return false;
        }

        $this->delete();

        return true;
    }
}
