<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoriaProducto extends Model
{
    protected $table = 'categorias_productos';

    use HasFactory;

    protected $fillable = ['name', 'description', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Producto::class);
    }
}
