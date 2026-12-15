<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barbero extends Model
{
    protected $table = 'barberos';

    use HasFactory;

    protected $fillable = ['usuario_id', 'bio', 'specialty', 'anios_experiencia', 'instagram', 'ruta_foto', 'activo', 'porcentaje_comision'];

    protected function casts(): array
    {
        return ['activo' => 'boolean', 'anios_experiencia' => 'integer', 'porcentaje_comision' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Servicio::class, 'barbero_servicio');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Horario::class);
    }

    public function blockedDays(): HasMany
    {
        return $this->hasMany(DiaBloqueado::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Cita::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(PagoBarbero::class)->latest('pagado_en');
    }

    /** Parte del barbero para un precio, según su % actual. */
    public function shareOf(int $price): int
    {
        return (int) round($price * $this->porcentaje_comision / 100);
    }

    public function portfolio(): HasMany
    {
        return $this->hasMany(ItemPortafolio::class)->latest();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Resena::class)->latest();
    }

    /** Agrega promedio y cantidad de calificaciones (reviews_avg_rating, reviews_count). */
    public function scopeWithRating(Builder $query): Builder
    {
        return $query->withAvg('reviews', 'rating')->withCount('reviews');
    }

    public function scopeActive(Builder $query): Builder
    {
        // Activo como barbero Y con la cuenta de usuario activa.
        return $query->where('activo', true)->whereHas('user', fn ($q) => $q->where('activo', true));
    }

    public function getNameAttribute(): string
    {
        return $this->user?->name ?? '';
    }
}
