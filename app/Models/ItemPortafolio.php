<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Foto de un corte en el portafolio del barbero. */
class ItemPortafolio extends Model
{
    protected $table = 'items_portafolio';

    protected $fillable = ['barbero_id', 'ruta_imagen', 'caption'];

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barbero::class, 'barbero_id');
    }
}
