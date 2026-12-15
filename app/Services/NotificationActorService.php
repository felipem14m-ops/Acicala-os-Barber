<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

/**
 * Resuelve quién originó cada notificación (el "remitente") para mostrar su foto
 * y su perfil. Usa `actor_id` y, en avisos antiguos sin ese dato, lo deduce de la cita.
 */
class NotificationActorService
{
    /**
     * Carga la relación `actor` en cada notificación con dos consultas en total.
     *
     * @param  Collection<int, DatabaseNotification>  $notifications
     * @return Collection<int, DatabaseNotification>
     */
    public function attach(Collection $notifications, User $recipient): Collection
    {
        $legacyAppointmentIds = $notifications
            ->filter(fn (DatabaseNotification $n) => empty($n->data['actor_id']) && ! empty($n->data['appointment_id']))
            ->map(fn (DatabaseNotification $n) => $n->data['appointment_id'])
            ->unique();

        $appointments = Appointment::with('barber:id,user_id')
            ->whereIn('id', $legacyAppointmentIds)
            ->get(['id', 'client_id', 'barber_id'])
            ->keyBy('id');

        $actorIds = $notifications->mapWithKeys(fn (DatabaseNotification $n) => [
            $n->id => $n->data['actor_id'] ?? $this->legacyActorId($appointments->get($n->data['appointment_id'] ?? 0), $recipient),
        ]);

        $users = User::with('barber:id,user_id,photo_path')
            ->whereIn('id', $actorIds->filter()->unique())
            ->get()
            ->keyBy('id');

        return $notifications->each(fn (DatabaseNotification $n) => $n->setRelation('actor', $users->get($actorIds[$n->id] ?? 0)));
    }

    /**
     * Perfil del remitente de una notificación del usuario. Solo se puede ver a
     * quien aparece en una notificación propia (no sirve para husmear otros perfiles).
     *
     * @return array<string, mixed>|null
     */
    public function profile(User $recipient, string $notificationId): ?array
    {
        $notification = $recipient->notifications()->whereKey($notificationId)->firstOrFail();
        $actor = $this->attach(collect([$notification]), $recipient)->first()->getRelation('actor');

        if (! $actor) {
            return null;
        }

        $actor->loadMissing('barber');
        $recipient->loadMissing('barber');
        $shared = $this->sharedAppointments($recipient, $actor);
        $canSeeContact = $recipient->isAdmin() || $shared->isNotEmpty();

        return [
            'id' => $actor->id,
            'name' => $actor->name,
            'avatar_url' => $actor->avatarUrl(),
            'role' => $actor->role->value,
            'role_label' => $actor->role->label(),
            'is_active' => $actor->is_active,
            'member_since' => $actor->created_at?->toDateString(),
            'email' => $recipient->isAdmin() ? $actor->email : null,
            'phone' => $canSeeContact ? $actor->phone : null,
            'barber' => $actor->isBarber() && $actor->barber ? [
                'id' => $actor->barber->id,
                'specialty' => $actor->barber->specialty,
                'years_experience' => $actor->barber->years_experience,
                'bio' => $actor->barber->bio,
                'profile_url' => route('barbers.show', $actor->barber->id, false),
            ] : null,
            'shared' => [
                'total' => $shared->count(),
                'completed' => $shared->where('status', AppointmentStatus::Completed)->count(),
                'last_at' => $shared->max('starts_at')?->toIso8601String(),
            ],
        ];
    }

    private function legacyActorId(?Appointment $appointment, User $recipient): ?int
    {
        if (! $appointment) {
            return null;
        }

        return $appointment->client_id === $recipient->id ? $appointment->barber?->user_id : $appointment->client_id;
    }

    /**
     * Citas entre el destinatario y el remitente (en cualquier sentido cliente/barbero).
     *
     * @return Collection<int, Appointment>
     */
    private function sharedAppointments(User $recipient, User $actor): Collection
    {
        $pairs = collect([[$recipient, $actor], [$actor, $recipient]])
            ->filter(fn (array $pair) => $pair[1]->barber !== null);

        if ($pairs->isEmpty()) {
            return collect();
        }

        return Appointment::query()
            ->where(function ($query) use ($pairs) {
                foreach ($pairs as [$client, $barberUser]) {
                    $query->orWhere(fn ($q) => $q->where('client_id', $client->id)->where('barber_id', $barberUser->barber->id));
                }
            })
            ->get(['id', 'status', 'starts_at']);
    }
}
