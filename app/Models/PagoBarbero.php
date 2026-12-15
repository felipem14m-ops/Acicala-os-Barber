<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Pago (liquidación) de la barbería a un barbero por un grupo de citas atendidas. */
class PagoBarbero extends Model
{
    protected $table = 'pagos_barberos';

    public const METHODS = ['efectivo' => 'Efectivo', 'transferencia' => 'Transferencia', 'nequi' => 'Nequi', 'daviplata' => 'Daviplata', 'otro' => 'Otro'];

    protected $fillable = [
        'barbero_id', 'periodo_desde', 'periodo_hasta', 'total_citas', 'gross', 'monto_barbero',
        'monto_barberia', 'method', 'reference', 'notes', 'pagado_en', 'creado_por',
    ];

    protected function casts(): array
    {
        return [
            'periodo_desde' => 'date',
            'periodo_hasta' => 'date',
            'pagado_en' => 'datetime',
            'total_citas' => 'integer',
            'gross' => 'integer',
            'monto_barbero' => 'integer',
            'monto_barberia' => 'integer',
        ];
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barbero::class, 'barbero_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Cita::class, 'pago_barbero_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creado_por');
    }

    public function toRow(): array
    {
        return [
            'id' => $this->id,
            'barbero_id' => $this->barbero_id,
            'barber' => $this->barber?->user?->name,
            'periodo_desde' => $this->periodo_desde->toDateString(),
            'periodo_hasta' => $this->periodo_hasta->toDateString(),
            'total_citas' => $this->total_citas,
            'gross' => $this->gross,
            'monto_barbero' => $this->monto_barbero,
            'monto_barberia' => $this->monto_barberia,
            'method' => $this->method,
            'method_label' => self::METHODS[$this->method] ?? $this->method,
            'reference' => $this->reference,
            'notes' => $this->notes,
            'pagado_en' => $this->pagado_en->toIso8601String(),
            'creado_por' => $this->creator?->name,
        ];
    }
}
