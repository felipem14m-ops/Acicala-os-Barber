<?php

namespace App\Http\Resources;

use App\Services\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BarberResource extends JsonResource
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
            'years_experience' => $this->years_experience,
            'instagram' => $this->instagram ? ltrim($this->instagram, '@') : null,
            'photo_url' => ImageStorage::url($this->photo_path),
            // El estado real solo lo ven el admin y el propio barbero.
            'is_active' => $this->when($isAdmin || $request->user()?->id === $this->user_id, $this->is_active, true),
            // Comisión: % que se queda el barbero; solo admin y el propio barbero.
            'commission_rate' => $this->when($isAdmin || $request->user()?->id === $this->user_id, fn () => (int) ($this->commission_rate ?? 50)),
            'rating' => $this->when(
                array_key_exists('reviews_avg_rating', $this->getAttributes()),
                fn () => $this->reviews_avg_rating !== null ? round((float) $this->reviews_avg_rating, 1) : null,
            ),
            'reviews_count' => $this->when(isset($this->reviews_count), fn () => (int) $this->reviews_count),
            'service_ids' => $this->whenLoaded('services', fn () => $this->services->pluck('id')),
            // Arreglo plano (sin envoltura {data: [...]}) para que Vue lo recorra directo.
            'portfolio' => $this->whenLoaded('portfolio', fn () => PortfolioItemResource::collection($this->portfolio)->resolve($request)),
        ];
    }
}
