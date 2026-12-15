<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MetodoPagoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'es_efectivo' => $this->es_efectivo,
            'requiere_referencia' => $this->requiere_referencia,
            'activo' => $this->activo,
            'orden' => $this->orden,
            'creado_por' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            'actualizado_por' => $this->whenLoaded('editor', fn () => $this->editor?->name),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'sales_count' => $this->whenCounted('sales'),
            'sales_total' => $this->when(isset($this->sales_total), fn () => (int) $this->sales_total),
        ];
    }
}
