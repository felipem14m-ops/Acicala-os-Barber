<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id', 'barber_id', 'service_id', 'starts_at', 'ends_at', 'status',
        'price', 'barber_share', 'payout_id', 'notes', 'cancelled_at', 'cancelled_by', 'cancellation_reason', 'reminders_sent',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'status' => AppointmentStatus::class,
            'price' => 'integer',
            'barber_share' => 'integer',
            'reminders_sent' => 'array',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(BarberPayout::class, 'payout_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /** Solo se califica una cita atendida y una sola vez. */
    public function canBeReviewed(): bool
    {
        if ($this->status !== AppointmentStatus::Completed) {
            return false;
        }

        return $this->relationLoaded('review') ? $this->review === null : ! $this->review()->exists();
    }

    /** Citas que ocupan agenda (pendientes o confirmadas). */
    public function scopeBlocking(Builder $query): Builder
    {
        return $query->whereIn('status', AppointmentStatus::blocking());
    }

    /** Citas que se cruzan con el intervalo [start, end). */
    public function scopeOverlapping(Builder $query, Carbon $start, Carbon $end): Builder
    {
        return $query->where('starts_at', '<', $end)->where('ends_at', '>', $start);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>=', now());
    }

    /** ¿Todavía está dentro del plazo para que el cliente cancele/reprograme? */
    public function isWithinCancellationWindow(): bool
    {
        $limit = config('barberia.cancellation_limit_hours');

        return now()->addHours($limit)->lte($this->starts_at);
    }
}
