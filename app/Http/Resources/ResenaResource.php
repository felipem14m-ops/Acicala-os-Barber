<?php

namespace App\Http\Resources;

use App\Services\AlmacenImagenes;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class ResenaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'comment' => $this->comment,
            // Privacidad: en público solo se muestra "Nombre I." del cliente.
            'author' => $this->whenLoaded('client', fn () => self::shortName($this->client->name)),
            'author_avatar' => $this->whenLoaded('client', fn () => AlmacenImagenes::url($this->client->ruta_avatar)),
            'service' => $this->whenLoaded('appointment', fn () => $this->appointment->service?->name),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }

    public static function shortName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $first = $parts[0] ?? 'Cliente';

        return isset($parts[1]) ? $first.' '.Str::upper(Str::substr($parts[1], 0, 1)).'.' : $first;
    }
}
