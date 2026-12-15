<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Fila de usuario para la gestión del administrador (web y API). */
class UsuarioAdminResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar_url' => $this->avatarUrl(),
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'activo' => $this->activo,
            'appointments_count' => $this->appointments_count,
            'created_at' => $this->created_at?->toIso8601String(),
            'is_me' => $this->resource->is($request->user()),
        ];
    }
}
