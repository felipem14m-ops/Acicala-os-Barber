<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiaBloqueado extends Model
{
    protected $table = 'dias_bloqueados';

    protected $fillable = ['barbero_id', 'date', 'reason'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d'];
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barbero::class, 'barbero_id');
    }
}
