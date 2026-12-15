<?php

namespace App\Models;

use Database\Factories\PaymentMethodFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Método con el que se paga una venta (efectivo, Nequi, tarjeta...). */
class PaymentMethod extends Model
{
    /** @use HasFactory<PaymentMethodFactory> */
    use HasFactory;

    protected $fillable = ['name', 'description', 'is_cash', 'requires_reference', 'is_active', 'sort_order'];

    protected $attributes = ['is_active' => true, 'is_cash' => false, 'requires_reference' => false, 'sort_order' => 0];

    protected function casts(): array
    {
        return [
            'is_cash' => 'boolean',
            'requires_reference' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Trazabilidad: registra automáticamente quién crea y quién modifica el método.
     */
    protected static function booted(): void
    {
        static::creating(function (self $method) {
            $method->created_by ??= auth()->id();
            $method->updated_by ??= auth()->id();
        });
        static::updating(fn (self $method) => $method->updated_by = auth()->id() ?? $method->updated_by);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** Ventas pagadas con este método. */
    public function sales(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /** Agrega cantidad de ventas (sales_count) y su valor total (sales_total). */
    public function scopeWithSalesSummary(Builder $query): Builder
    {
        return $query->withCount('sales')->addSelect([
            'sales_total' => InventoryMovement::query()
                ->selectRaw('COALESCE(SUM(quantity * unit_price), 0)')
                ->whereColumn('payment_method_id', 'payment_methods.id'),
        ]);
    }

    /** Con ventas se desactiva (conserva el historial); sin ventas se elimina. Devuelve true si se eliminó. */
    public function retire(): bool
    {
        if ($this->sales()->exists()) {
            $this->update(['is_active' => false]);

            return false;
        }

        $this->delete();

        return true;
    }
}
