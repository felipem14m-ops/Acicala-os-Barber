<?php

namespace App\Http\Resources;

use App\Services\AlmacenImagenes;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemPortafolioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => AlmacenImagenes::url($this->ruta_imagen),
            'caption' => $this->caption,
        ];
    }
}
