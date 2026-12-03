<?php

namespace App\Http\Resources;

use App\Services\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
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
                'avatar_url' => ImageStorage::url($this->client->avatar_path),
            ]),
            'barber' => $this->whenLoaded('barber', fn () => [
                'id' => $this->barber->id,
                'name' => $this->barber->user->name,
                'photo_url' => ImageStorage::url($this->barber->photo_path),
            ]),
            // resolve(): sin esto Inertia lo envía envuelto en {"data": …} y la vista no ve service.name.
            'service' => $this->whenLoaded('service', fn () => ServiceResource::make($this->service)->resolve($request)),
        ];
    }
}
