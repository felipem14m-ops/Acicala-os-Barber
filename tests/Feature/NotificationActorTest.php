<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentBooked;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationActorTest extends TestCase
{
    use RefreshDatabase;

    public function test_bell_shows_the_other_party_and_its_profile(): void
    {
        $appointment = Appointment::factory()->create();
        $barberUser = $appointment->barber->user;
        $barberUser->notify(new AppointmentBooked($appointment, forBarber: true));
        $notification = $barberUser->notifications()->sole();

        $this->actingAs($barberUser)->getJson(route('notifications.recent'))
            ->assertOk()
            ->assertJsonPath('items.0.actor.id', $appointment->client_id)
            ->assertJsonPath('items.0.actor.name', $appointment->client->name);

        $this->actingAs($barberUser)->getJson(route('notifications.actor', $notification->id))
            ->assertOk()
            ->assertJsonPath('data.id', $appointment->client_id)
            ->assertJsonPath('data.shared.total', 1)
            ->assertJsonPath('data.phone', $appointment->client->phone)
            ->assertJsonPath('data.email', null);
    }

    public function test_client_sees_barber_profile_link_and_legacy_notifications_resolve_actor(): void
    {
        $appointment = Appointment::factory()->create();
        $client = $appointment->client;
        // Aviso antiguo, guardado antes de existir actor_id.
        $client->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => AppointmentBooked::class,
            'data' => ['appointment_id' => $appointment->id, 'title' => 'Cita agendada', 'body' => '...', 'type' => 'booked'],
        ]);
        $id = $client->notifications()->sole()->id;

        $this->actingAs($client)->getJson(route('notifications.actor', $id))
            ->assertOk()
            ->assertJsonPath('data.id', $appointment->barber->user_id)
            ->assertJsonPath('data.barber.profile_url', route('barbers.show', $appointment->barber_id, false));
    }

    public function test_cannot_view_actor_of_someone_elses_notification(): void
    {
        $appointment = Appointment::factory()->create();
        $appointment->client->notify(new AppointmentBooked($appointment));
        $id = $appointment->client->notifications()->sole()->id;

        $this->actingAs(User::factory()->create())->getJson(route('notifications.actor', $id))->assertNotFound();
    }
}
