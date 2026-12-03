<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\User;
use App\Notifications\AppointmentBooked;
use App\Services\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private Barber $barber;

    private Service $service;

    private User $client;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        // Lunes 7 de diciembre de 2026, 8:00 a.m. (Bogotá)
        $this->travelTo(Carbon::parse('2026-12-07 08:00:00'));

        $this->service = Service::factory()->create(['duration_minutes' => 30, 'price' => 25000]);
        $this->barber = Barber::factory()->withDefaultSchedule()->create();
        $this->barber->services()->attach($this->service);
        $this->client = User::factory()->create();
    }

    private function slots(string $date = '2026-12-07')
    {
        return app(AvailabilityService::class)->slotsFor($this->barber, $this->service, $date)->pluck('label');
    }

    public function test_slots_respect_schedule_and_breaks(): void
    {
        $slots = $this->slots();

        $this->assertSame('9:00 am', $slots->first());
        $this->assertSame('6:30 pm', $slots->last());   // 18:30 + 30 min = cierre 19:00
        $this->assertNotContains('1:00 pm', $slots);    // almuerzo
        $this->assertNotContains('12:45 pm', $slots);   // se cruzaría con el almuerzo
        $this->assertContains('2:00 pm', $slots);
    }

    public function test_no_slots_on_sunday_or_blocked_day(): void
    {
        $this->assertCount(0, $this->slots('2026-12-06'));

        $this->barber->blockedDays()->create(['date' => '2026-12-08']);
        $this->assertCount(0, $this->slots('2026-12-08'));
    }

    public function test_client_can_book_and_slot_disappears(): void
    {
        $this->actingAs($this->client)
            ->post(route('booking.store'), [
                'service_id' => $this->service->id,
                'barber_id' => $this->barber->id,
                'starts_at' => '2026-12-07T10:00:00-05:00',
            ])
            ->assertRedirect(route('appointments.index'))
            ->assertSessionHasNoErrors();

        $appointment = Appointment::sole();
        $this->assertSame('2026-12-07 10:30:00', $appointment->ends_at->format('Y-m-d H:i:s'));
        $this->assertSame(25000, $appointment->price);
        $this->assertNotContains('10:00 am', $this->slots());
        $this->assertNotContains('9:45 am', $this->slots()); // 9:45-10:15 se cruza
        Notification::assertSentTo($this->client, AppointmentBooked::class);
        Notification::assertSentTo($this->barber->user, AppointmentBooked::class);
    }

    public function test_overlapping_booking_is_rejected(): void
    {
        Appointment::factory()->create([
            'barber_id' => $this->barber->id, 'service_id' => $this->service->id,
            'starts_at' => '2026-12-07 10:00:00', 'ends_at' => '2026-12-07 10:30:00',
        ]);

        $this->actingAs($this->client)
            ->post(route('booking.store'), [
                'service_id' => $this->service->id,
                'barber_id' => $this->barber->id,
                'starts_at' => '2026-12-07T10:15:00-05:00',
            ])
            ->assertSessionHasErrors('starts_at');

        $this->assertSame(1, Appointment::count());
    }

    public function test_client_cannot_cancel_inside_time_limit(): void
    {
        $appointment = Appointment::factory()->create([
            'client_id' => $this->client->id, 'barber_id' => $this->barber->id, 'service_id' => $this->service->id,
            'starts_at' => '2026-12-07 09:30:00', 'ends_at' => '2026-12-07 10:00:00',
        ]);

        $this->actingAs($this->client)
            ->patch(route('appointments.cancel', $appointment))
            ->assertSessionHasErrors('status');

        $this->assertSame(AppointmentStatus::Confirmed, $appointment->fresh()->status);
    }

    public function test_client_can_cancel_and_reschedule_in_time(): void
    {
        $appointment = Appointment::factory()->create([
            'client_id' => $this->client->id, 'barber_id' => $this->barber->id, 'service_id' => $this->service->id,
            'starts_at' => '2026-12-07 15:00:00', 'ends_at' => '2026-12-07 15:30:00',
        ]);

        $this->actingAs($this->client)
            ->patch(route('appointments.reschedule', $appointment), ['starts_at' => '2026-12-07T15:15:00-05:00'])
            ->assertSessionHasNoErrors();
        $this->assertSame('15:15', $appointment->fresh()->starts_at->format('H:i'));

        $this->actingAs($this->client)->patch(route('appointments.cancel', $appointment))->assertSessionHasNoErrors();
        $this->assertSame(AppointmentStatus::Cancelled, $appointment->fresh()->status);
        $this->assertContains('3:00 pm', $this->slots()); // el cupo se libera
    }

    public function test_other_clients_cannot_touch_my_appointment(): void
    {
        $appointment = Appointment::factory()->create([
            'client_id' => $this->client->id, 'barber_id' => $this->barber->id, 'service_id' => $this->service->id,
        ]);

        $this->actingAs(User::factory()->create())
            ->patch(route('appointments.cancel', $appointment))
            ->assertForbidden();
    }

    public function test_barber_marks_attended_and_roles_are_enforced(): void
    {
        $appointment = Appointment::factory()->create([
            'client_id' => $this->client->id, 'barber_id' => $this->barber->id, 'service_id' => $this->service->id,
        ]);

        // Antes de la hora de la cita no se puede marcar atendida.
        $this->actingAs($this->barber->user)
            ->patch(route('appointments.status', $appointment), ['status' => 'completed'])
            ->assertSessionHasErrors('status');
        $this->assertSame(AppointmentStatus::Confirmed, $appointment->fresh()->status);

        // Llegada la hora, sí.
        $this->travelTo($appointment->starts_at->copy()->addMinutes(20));
        $this->actingAs($this->barber->user)
            ->patch(route('appointments.status', $appointment), ['status' => 'completed'])
            ->assertSessionHasNoErrors();
        $this->assertSame(AppointmentStatus::Completed, $appointment->fresh()->status);

        $this->actingAs($this->client)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->client)->get(route('barber.agenda'))->assertForbidden();
        $this->actingAs($this->barber->user)->get(route('barber.agenda'))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertOk();
    }

    public function test_booking_page_returns_slots_with_partial_reload(): void
    {
        $this->actingAs($this->client)
            ->get(route('booking.create', [
                'service_id' => $this->service->id, 'barber_id' => $this->barber->id, 'date' => '2026-12-07',
            ]), [
                'X-Inertia' => 'true',
                'X-Inertia-Partial-Component' => 'Booking/Create',
                'X-Inertia-Partial-Data' => 'slots',
                'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()),
            ])
            ->assertOk()
            ->assertJsonPath('props.slots.0.label', '9:00 am');
    }

    public function test_api_flow_for_flutter(): void
    {
        $token = $this->postJson('/api/v1/auth/login', [
            'email' => $this->client->email, 'password' => 'password', 'device_name' => 'pixel',
        ])->assertOk()->json('token');

        $this->getJson("/api/v1/barbers/{$this->barber->id}/availability?service_id={$this->service->id}&date=2026-12-07")
            ->assertOk()->assertJsonPath('data.0.label', '9:00 am');

        $this->withToken($token)->postJson('/api/v1/appointments', [
            'service_id' => $this->service->id,
            'barber_id' => $this->barber->id,
            'starts_at' => '2026-12-07T11:00:00-05:00',
        ])->assertCreated()->assertJsonPath('data.status', 'confirmed');

        $this->withToken($token)->postJson('/api/v1/appointments', [
            'service_id' => $this->service->id,
            'barber_id' => $this->barber->id,
            'starts_at' => '2026-12-07T11:00:00-05:00',
        ])->assertUnprocessable()->assertJsonValidationErrors('starts_at');

        $this->withToken($token)->postJson('/api/v1/devices', ['token' => 'fcm-abc', 'platform' => 'android'])->assertCreated();
        $this->withToken($token)->getJson('/api/v1/appointments')->assertOk()->assertJsonCount(1, 'data');
    }
}
