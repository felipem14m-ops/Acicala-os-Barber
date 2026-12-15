<?php

namespace App\Models;

use App\Enums\EstadoCita;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Cita extends Model
{
    protected $table = 'citas';

    use HasFactory;

    protected $fillable = [
        'cliente_id', 'barbero_id', 'servicio_id', 'inicia_en', 'termina_en', 'status',
        'price', 'parte_barbero', 'pago_barbero_id', 'notes', 'cancelada_en', 'cancelada_por', 'motivo_cancelacion', 'recordatorios_enviados',
    ];

    protected function casts(): array
    {
        return [
            'inicia_en' => 'datetime',
            'termina_en' => 'datetime',
            'cancelada_en' => 'datetime',
            'status' => EstadoCita::class,
            'price' => 'integer',
            'parte_barbero' => 'integer',
            'recordatorios_enviados' => 'array',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'cliente_id');
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barbero::class, 'barbero_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'servicio_id');
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(PagoBarbero::class, 'pago_barbero_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Resena::class);
    }

    /** Solo se califica una cita atendida y una sola vez. */
    public function canBeReviewed(): bool
    {
        if ($this->status !== EstadoCita::Completed) {
            return false;
        }

        return $this->relationLoaded('review') ? $this->review === null : ! $this->review()->exists();
    }

    /** Citas que ocupan agenda (pendientes o confirmadas). */
    public function scopeBlocking(Builder $query): Builder
    {
        return $query->whereIn('status', EstadoCita::blocking());
    }

    /** Citas que se cruzan con el intervalo [start, end). */
    public function scopeOverlapping(Builder $query, Carbon $start, Carbon $end): Builder
    {
        return $query->where('inicia_en', '<', $end)->where('termina_en', '>', $start);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('inicia_en', '>=', now());
    }

    /** ¿Todavía está dentro del plazo para que el cliente cancele/reprograme? */
    public function isWithinCancellationWindow(): bool
    {
        $limit = config('barberia.cancellation_limit_hours');

        return now()->addHours($limit)->lte($this->inicia_en);
    }
}
