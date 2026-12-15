<?php

namespace App\Http\Resources;

use App\Services\AlmacenImagenes;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CitaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'inicia_en' => $this->inicia_en->toIso8601String(),
            'termina_en' => $this->termina_en->toIso8601String(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'price' => $this->price,
            'notes' => $this->notes,
            'can_modify' => $this->status->isActive() && (
                ! $request->user()?->isClient() || $this->isWithinCancellationWindow()
            ),
            'can_review' => $request->user()?->can('review', $this->resource) ?? false,
            'review' => $this->whenLoaded('review', fn () => $this->review ? [
                'rating' => $this->review->rating,
                'comment' => $this->review->comment,
            ] : null),
            'client' => $this->whenLoaded('client', fn () => [
                'id' => $this->client->id,
                'name' => $this->client->name,
                'phone' => $this->client->phone,
                'avatar_url' => AlmacenImagenes::url($this->client->ruta_avatar),
            ]),
            'barber' => $this->whenLoaded('barber', fn () => [
                'id' => $this->barber->id,
                'name' => $this->barber->user->name,
                'photo_url' => AlmacenImagenes::url($this->barber->ruta_foto),
            ]),
            // resolve(): sin esto Inertia lo envía envuelto en {"data": …} y la vista no ve service.name.
            'service' => $this->whenLoaded('service', fn () => ServicioResource::make($this->service)->resolve($request)),
        ];
    }
}
