<?php

namespace App\Http\Resources;

use App\Services\AlmacenImagenes;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'categoria_producto_id' => $this->categoria_producto_id,
            'category' => $this->whenLoaded('category', fn () => $this->category->name),
            'name' => $this->name,
            'description' => $this->description,
            'photo_url' => AlmacenImagenes::url($this->ruta_foto),
            'price' => $this->price,
            'cost' => $this->cost,
            'stock' => $this->stock,
            'stock_minimo' => $this->stock_minimo,
            'is_low_stock' => $this->isLowStock(),
            'activo' => $this->activo,
        ];
    }
}
