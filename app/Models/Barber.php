<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barber extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'bio', 'specialty', 'years_experience', 'instagram', 'photo_path', 'is_active', 'commission_rate'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'years_experience' => 'integer', 'commission_rate' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function blockedDays(): HasMany
    {
        return $this->hasMany(BlockedDay::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(BarberPayout::class)->latest('paid_at');
    }

    /** Parte del barbero para un precio, según su % actual. */
    public function shareOf(int $price): int
    {
        return (int) round($price * $this->commission_rate / 100);
    }

    public function portfolio(): HasMany
    {
        return $this->hasMany(PortfolioItem::class)->latest();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest();
    }

    /** Agrega promedio y cantidad de calificaciones (reviews_avg_rating, reviews_count). */
    public function scopeWithRating(Builder $query): Builder
    {
        return $query->withAvg('reviews', 'rating')->withCount('reviews');
    }

    public function scopeActive(Builder $query): Builder
    {
        // Activo como barbero Y con la cuenta de usuario activa.
        return $query->where('is_active', true)->whereHas('user', fn ($q) => $q->where('is_active', true));
    }

    public function getNameAttribute(): string
    {
        return $this->user?->name ?? '';
    }
}
