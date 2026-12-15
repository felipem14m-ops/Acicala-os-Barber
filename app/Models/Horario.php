<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Horario extends Model
{
    protected $table = 'horarios';

    protected $fillable = ['barbero_id', 'dia_semana', 'hora_inicio', 'hora_fin'];

    protected function casts(): array
    {
        return ['dia_semana' => 'integer'];
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barbero::class, 'barbero_id');
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(DescansoHorario::class)->orderBy('hora_inicio');
    }
}
