<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificacionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->data['title'] ?? '',
            'body' => $this->data['body'] ?? '',
            'cita_id' => $this->data['cita_id'] ?? null,
            'type' => $this->data['type'] ?? 'info',
            'url' => $this->data['url'] ?? null,
            'actor' => $this->relationLoaded('actor') && $this->getRelation('actor')
                ? RemitenteNotificacionResource::make($this->getRelation('actor'))->resolve($request)
                : null,
            'read' => $this->read_at !== null,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
