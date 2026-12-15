<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Calificación (1-5) que deja el cliente después de una cita atendida. */
class Resena extends Model
{
    protected $table = 'resenas';

    protected $fillable = ['cita_id', 'cliente_id', 'barbero_id', 'rating', 'comment'];

    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Cita::class, 'cita_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'cliente_id');
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barbero::class, 'barbero_id');
    }
}
