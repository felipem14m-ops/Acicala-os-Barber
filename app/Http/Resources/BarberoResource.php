<?php

namespace App\Http\Resources;

use App\Services\AlmacenImagenes;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BarberoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isAdmin = (bool) $request->user()?->isAdmin();

        return [
            'id' => $this->id,
            'name' => $this->user->name,
            // Datos de contacto: solo el admin (privacidad del barbero).
            'email' => $this->when($isAdmin, $this->user->email),
            'phone' => $this->when($isAdmin, $this->user->phone),
            'bio' => $this->bio,
            'specialty' => $this->specialty,
            'anios_experiencia' => $this->anios_experiencia,
            'instagram' => $this->instagram ? ltrim($this->instagram, '@') : null,
            'photo_url' => AlmacenImagenes::url($this->ruta_foto),
            // El estado real solo lo ven el admin y el propio barbero.
            'activo' => $this->when($isAdmin || $request->user()?->id === $this->usuario_id, $this->activo, true),
            // Comisión: % que se queda el barbero; solo admin y el propio barbero.
            'porcentaje_comision' => $this->when($isAdmin || $request->user()?->id === $this->usuario_id, fn () => (int) ($this->porcentaje_comision ?? 50)),
            'rating' => $this->when(
                array_key_exists('reviews_avg_rating', $this->getAttributes()),
                fn () => $this->reviews_avg_rating !== null ? round((float) $this->reviews_avg_rating, 1) : null,
            ),
            'reviews_count' => $this->when(isset($this->reviews_count), fn () => (int) $this->reviews_count),
            'service_ids' => $this->whenLoaded('services', fn () => $this->services->pluck('id')),
            // Arreglo plano (sin envoltura {data: [...]}) para que Vue lo recorra directo.
            'portfolio' => $this->whenLoaded('portfolio', fn () => ItemPortafolioResource::collection($this->portfolio)->resolve($request)),
        ];
    }
}
