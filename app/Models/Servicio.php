<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Servicio extends Model
{
    protected $table = 'servicios';

    use HasFactory;

    protected $fillable = ['name', 'description', 'duracion_minutos', 'price', 'activo'];

    protected function casts(): array
    {
        return [
            'duracion_minutos' => 'integer',
            'price' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function barbers(): BelongsToMany
    {
        return $this->belongsToMany(Barbero::class, 'barbero_servicio');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Cita::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    /** Retirar del catálogo: si ya tiene citas se desactiva para conservar el historial. */
    public function retire(): void
    {
        $this->appointments()->exists()
            ? $this->update(['activo' => false])
            : $this->delete();
    }
}
