<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Foto de un corte en el portafolio del barbero. */
class PortfolioItem extends Model
{
    protected $fillable = ['barber_id', 'image_path', 'caption'];

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }
}
