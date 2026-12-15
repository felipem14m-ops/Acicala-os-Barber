<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DescansoHorario extends Model
{
    protected $table = 'descansos_horario';

    protected $fillable = ['horario_id', 'hora_inicio', 'hora_fin'];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Horario::class, 'horario_id');
    }
}
