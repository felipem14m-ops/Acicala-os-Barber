<?php

namespace App\Queries;

use App\Enums\EstadoCita;
use App\Models\Barbero;
use App\Models\Cita;
use App\Models\Resena;
use App\Models\Usuario;
use App\Services\AlmacenImagenes;
use Illuminate\Support\Collection;

/**
 * Ficha del cliente para el barbero: contacto, historial y preferencias.
 * Solo cuenta las citas del cliente CON ESE barbero (no ve lo que hizo con otros).
 */
class ResumenCliente
{
    private const HISTORY = 6;

    /**
     * @param  iterable<int>  $clientIds
     * @return array<int, array> Mapa cliente_id => ficha
     */
    public static function for(Barbero $barber, iterable $clientIds): array
    {
        $ids = collect($clientIds)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }

        $clients = Usuario::query()->whereKey($ids)->get()->keyBy('id');
        $history = Cita::query()
            ->where('barbero_id', $barber->id)
            ->whereIn('cliente_id', $ids)
            ->with('service:id,name')
            ->orderByDesc('inicia_en')
            ->get()
            ->groupBy('cliente_id');
        $reviews = Resena::query()
            ->where('barbero_id', $barber->id)
            ->whereIn('cliente_id', $ids)
            ->latest()
            ->get()
            ->groupBy('cliente_id');

        return $clients->mapWithKeys(function (Usuario $client) use ($history, $reviews) {
            /** @var Collection $mine */
            $mine = $history->get($client->id, collect());
            $done = $mine->where('status', EstadoCita::Completed);
            $last = $done->first();
            $favorite = $done->countBy('servicio_id')->sortDesc()->keys()->first();
            $clientReviews = $reviews->get($client->id, collect());

            return [$client->id => [
                'id' => $client->id,
                'name' => $client->name,
                'email' => $client->email,
                'phone' => $client->phone,
                'avatar_url' => AlmacenImagenes::url($client->ruta_avatar),
                'member_since' => $client->created_at?->toDateString(),
                'visits' => $done->count(),
                'no_shows' => $mine->where('status', EstadoCita::NoShow)->count(),
                'cancellations' => $mine->where('status', EstadoCita::Cancelled)->count(),
                'total_spent' => (int) $done->sum('price'),
                'first_visit' => $done->last()?->inicia_en->toIso8601String(),
                'last_visit' => $last ? [
                    'date' => $last->inicia_en->toIso8601String(),
                    'service' => $last->service?->name,
                ] : null,
                'favorite_service' => $favorite ? $done->firstWhere('servicio_id', $favorite)?->service?->name : null,
                'avg_rating' => $clientReviews->isNotEmpty() ? round($clientReviews->avg('rating'), 1) : null,
                'last_review' => ($r = $clientReviews->first()) ? [
                    'rating' => $r->rating,
                    'comment' => $r->comment,
                    'date' => $r->created_at?->toIso8601String(),
                ] : null,
                'history' => $mine->take(self::HISTORY)->map(fn (Cita $a) => [
                    'id' => $a->id,
                    'date' => $a->inicia_en->toIso8601String(),
                    'service' => $a->service?->name,
                    'status' => $a->status->value,
                    'status_label' => $a->status->label(),
                    'price' => (int) $a->price,
                    'notes' => $a->notes,
                ])->values(),
            ]];
        })->all();
    }
}
