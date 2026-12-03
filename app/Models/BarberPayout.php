<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Pago (liquidación) de la barbería a un barbero por un grupo de citas atendidas. */
class BarberPayout extends Model
{
    public const METHODS = ['efectivo' => 'Efectivo', 'transferencia' => 'Transferencia', 'nequi' => 'Nequi', 'daviplata' => 'Daviplata', 'otro' => 'Otro'];

    protected $fillable = [
        'barber_id', 'period_from', 'period_to', 'appointments_count', 'gross', 'barber_amount',
        'shop_amount', 'method', 'reference', 'notes', 'paid_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'period_from' => 'date',
            'period_to' => 'date',
            'paid_at' => 'datetime',
            'appointments_count' => 'integer',
            'gross' => 'integer',
            'barber_amount' => 'integer',
            'shop_amount' => 'integer',
        ];
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'payout_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function toRow(): array
    {
        return [
            'id' => $this->id,
            'barber_id' => $this->barber_id,
            'barber' => $this->barber?->user?->name,
            'period_from' => $this->period_from->toDateString(),
            'period_to' => $this->period_to->toDateString(),
            'appointments_count' => $this->appointments_count,
            'gross' => $this->gross,
            'barber_amount' => $this->barber_amount,
            'shop_amount' => $this->shop_amount,
            'method' => $this->method,
            'method_label' => self::METHODS[$this->method] ?? $this->method,
            'reference' => $this->reference,
            'notes' => $this->notes,
            'paid_at' => $this->paid_at->toIso8601String(),
            'created_by' => $this->creator?->name,
        ];
    }
}
