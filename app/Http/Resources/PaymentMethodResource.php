<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentMethodResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'is_cash' => $this->is_cash,
            'requires_reference' => $this->requires_reference,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
            'created_by' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            'updated_by' => $this->whenLoaded('editor', fn () => $this->editor?->name),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'sales_count' => $this->whenCounted('sales'),
            'sales_total' => $this->when(isset($this->sales_total), fn () => (int) $this->sales_total),
        ];
    }
}
