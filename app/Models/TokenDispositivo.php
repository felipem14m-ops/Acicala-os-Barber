<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TokenDispositivo extends Model
{
    protected $table = 'tokens_dispositivos';

    protected $fillable = ['usuario_id', 'token', 'platform', 'ultimo_uso_en'];

    protected function casts(): array
    {
        return ['ultimo_uso_en' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
