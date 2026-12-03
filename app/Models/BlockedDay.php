<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedDay extends Model
{
    protected $fillable = ['barber_id', 'date', 'reason'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d'];
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }
}
