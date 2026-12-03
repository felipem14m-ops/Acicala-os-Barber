<?php

namespace App\Queries;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Review;
use App\Models\User;
use App\Services\ImageStorage;
use Illuminate\Support\Collection;

/**
 * Ficha del cliente para el barbero: contacto, historial y preferencias.
 * Solo cuenta las citas del cliente CON ESE barbero (no ve lo que hizo con otros).
 */
class ClientInsights
{
    private const HISTORY = 6;

    /**
     * @param  iterable<int>  $clientIds
     * @return array<int, array> Mapa client_id => ficha
     */
    public static function for(Barber $barber, iterable $clientIds): array
    {
        $ids = collect($clientIds)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }

        $clients = User::query()->whereKey($ids)->get()->keyBy('id');
        $history = Appointment::query()
            ->where('barber_id', $barber->id)
            ->whereIn('client_id', $ids)
            ->with('service:id,name')
            ->orderByDesc('starts_at')
            ->get()
            ->groupBy('client_id');
        $reviews = Review::query()
            ->where('barber_id', $barber->id)
            ->whereIn('client_id', $ids)
            ->latest()
            ->get()
            ->groupBy('client_id');

        return $clients->mapWithKeys(function (User $client) use ($history, $reviews) {
            /** @var Collection $mine */
            $mine = $history->get($client->id, collect());
            $done = $mine->where('status', AppointmentStatus::Completed);
            $last = $done->first();
            $favorite = $done->countBy('service_id')->sortDesc()->keys()->first();
            $clientReviews = $reviews->get($client->id, collect());

            return [$client->id => [
                'id' => $client->id,
                'name' => $client->name,
                'email' => $client->email,
                'phone' => $client->phone,
                'avatar_url' => ImageStorage::url($client->avatar_path),
                'member_since' => $client->created_at?->toDateString(),
                'visits' => $done->count(),
                'no_shows' => $mine->where('status', AppointmentStatus::NoShow)->count(),
                'cancellations' => $mine->where('status', AppointmentStatus::Cancelled)->count(),
                'total_spent' => (int) $done->sum('price'),
                'first_visit' => $done->last()?->starts_at->toIso8601String(),
                'last_visit' => $last ? [
                    'date' => $last->starts_at->toIso8601String(),
                    'service' => $last->service?->name,
                ] : null,
                'favorite_service' => $favorite ? $done->firstWhere('service_id', $favorite)?->service?->name : null,
                'avg_rating' => $clientReviews->isNotEmpty() ? round($clientReviews->avg('rating'), 1) : null,
                'last_review' => ($r = $clientReviews->first()) ? [
                    'rating' => $r->rating,
                    'comment' => $r->comment,
                    'date' => $r->created_at?->toIso8601String(),
                ] : null,
                'history' => $mine->take(self::HISTORY)->map(fn (Appointment $a) => [
                    'id' => $a->id,
                    'date' => $a->starts_at->toIso8601String(),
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
