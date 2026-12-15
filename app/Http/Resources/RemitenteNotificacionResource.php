<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Resumen del remitente de una notificación (foto, nombre y rol). */
class RemitenteNotificacionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'avatar_url' => $this->avatarUrl(),
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
        ];
    }
}
