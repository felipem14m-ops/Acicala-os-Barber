<?php

namespace Tests\Feature;

use App\Enums\EstadoCita;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Barbero;
use App\Models\Cita;
use App\Models\Servicio;
use App\Models\Usuario;
use App\Notifications\CitaAgendada;
use App\Services\DisponibilidadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ReservaTest extends TestCase
{
    use RefreshDatabase;

    private Barbero $barber;

    private Servicio $service;

    private Usuario $client;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        // Lunes 7 de diciembre de 2026, 8:00 a.m. (Bogotá)
        $this->travelTo(Carbon::parse('2026-12-07 08:00:00'));

        $this->service = Servicio::factory()->create(['duracion_minutos' => 30, 'price' => 25000]);
        $this->barber = Barbero::factory()->withDefaultSchedule()->create();
        $this->barber->services()->attach($this->service);
        $this->client = Usuario::factory()->create();
    }

    private function slots(string $date = '2026-12-07')
    {
        return app(DisponibilidadService::class)->slotsFor($this->barber, $this->service, $date)->pluck('label');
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
                'servicio_id' => $this->service->id,
                'barbero_id' => $this->barber->id,
                'inicia_en' => '2026-12-07T10:00:00-05:00',
            ])
            ->assertRedirect(route('appointments.index'))
            ->assertSessionHasNoErrors();

        $appointment = Cita::sole();
        $this->assertSame('2026-12-07 10:30:00', $appointment->termina_en->format('Y-m-d H:i:s'));
        $this->assertSame(25000, $appointment->price);
        $this->assertNotContains('10:00 am', $this->slots());
        $this->assertNotContains('9:45 am', $this->slots()); // 9:45-10:15 se cruza
        Notification::assertSentTo($this->client, CitaAgendada::class);
        Notification::assertSentTo($this->barber->user, CitaAgendada::class);
    }

    public function test_overlapping_booking_is_rejected(): void
    {
        Cita::factory()->create([
            'barbero_id' => $this->barber->id, 'servicio_id' => $this->service->id,
            'inicia_en' => '2026-12-07 10:00:00', 'termina_en' => '2026-12-07 10:30:00',
        ]);

        $this->actingAs($this->client)
            ->post(route('booking.store'), [
                'servicio_id' => $this->service->id,
                'barbero_id' => $this->barber->id,
                'inicia_en' => '2026-12-07T10:15:00-05:00',
            ])
            ->assertSessionHasErrors('inicia_en');

        $this->assertSame(1, Cita::count());
    }

    public function test_client_cannot_cancel_inside_time_limit(): void
    {
        $appointment = Cita::factory()->create([
            'cliente_id' => $this->client->id, 'barbero_id' => $this->barber->id, 'servicio_id' => $this->service->id,
            'inicia_en' => '2026-12-07 09:30:00', 'termina_en' => '2026-12-07 10:00:00',
        ]);

        $this->actingAs($this->client)
            ->patch(route('appointments.cancel', $appointment))
            ->assertSessionHasErrors('status');

        $this->assertSame(EstadoCita::Confirmed, $appointment->fresh()->status);
    }

    public function test_client_can_cancel_and_reschedule_in_time(): void
    {
        $appointment = Cita::factory()->create([
            'cliente_id' => $this->client->id, 'barbero_id' => $this->barber->id, 'servicio_id' => $this->service->id,
            'inicia_en' => '2026-12-07 15:00:00', 'termina_en' => '2026-12-07 15:30:00',
        ]);

        $this->actingAs($this->client)
            ->patch(route('appointments.reschedule', $appointment), ['inicia_en' => '2026-12-07T15:15:00-05:00'])
            ->assertSessionHasNoErrors();
        $this->assertSame('15:15', $appointment->fresh()->inicia_en->format('H:i'));

        $this->actingAs($this->client)->patch(route('appointments.cancel', $appointment))->assertSessionHasNoErrors();
        $this->assertSame(EstadoCita::Cancelled, $appointment->fresh()->status);
        $this->assertContains('3:00 pm', $this->slots()); // el cupo se libera
    }

    public function test_other_clients_cannot_touch_my_appointment(): void
    {
        $appointment = Cita::factory()->create([
            'cliente_id' => $this->client->id, 'barbero_id' => $this->barber->id, 'servicio_id' => $this->service->id,
        ]);

        $this->actingAs(Usuario::factory()->create())
            ->patch(route('appointments.cancel', $appointment))
            ->assertForbidden();
    }

    public function test_barber_marks_attended_and_roles_are_enforced(): void
    {
        $appointment = Cita::factory()->create([
            'cliente_id' => $this->client->id, 'barbero_id' => $this->barber->id, 'servicio_id' => $this->service->id,
        ]);

        // Antes de la hora de la cita no se puede marcar atendida.
        $this->actingAs($this->barber->user)
            ->patch(route('appointments.status', $appointment), ['status' => 'completed'])
            ->assertSessionHasErrors('status');
        $this->assertSame(EstadoCita::Confirmed, $appointment->fresh()->status);

        // Llegada la hora, sí.
        $this->travelTo($appointment->inicia_en->copy()->addMinutes(20));
        $this->actingAs($this->barber->user)
            ->patch(route('appointments.status', $appointment), ['status' => 'completed'])
            ->assertSessionHasNoErrors();
        $this->assertSame(EstadoCita::Completed, $appointment->fresh()->status);

        $this->actingAs($this->client)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->client)->get(route('barber.agenda'))->assertForbidden();
        $this->actingAs($this->barber->user)->get(route('barber.agenda'))->assertOk();
        $this->actingAs(Usuario::factory()->admin()->create())->get(route('admin.dashboard'))->assertOk();
    }

    public function test_booking_page_returns_slots_with_partial_reload(): void
    {
        $this->actingAs($this->client)
            ->get(route('booking.create', [
                'servicio_id' => $this->service->id, 'barbero_id' => $this->barber->id, 'date' => '2026-12-07',
            ]), [
                'X-Inertia' => 'true',
                'X-Inertia-Partial-Component' => 'Reservas/Crear',
                'X-Inertia-Partial-Data' => 'slots',
                'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()),
            ])
            ->assertOk()
            ->assertJsonPath('props.slots.0.label', '9:00 am');
    }

    public function test_api_flow_for_flutter(): void
    {
        $token = $this->postJson('/api/v1/autenticacion/iniciar-sesion', [
            'email' => $this->client->email, 'password' => 'password', 'device_name' => 'pixel',
        ])->assertOk()->json('token');

        $this->getJson("/api/v1/barberos/{$this->barber->id}/disponibilidad?servicio_id={$this->service->id}&date=2026-12-07")
            ->assertOk()->assertJsonPath('data.0.label', '9:00 am');

        $this->withToken($token)->postJson('/api/v1/citas', [
            'servicio_id' => $this->service->id,
            'barbero_id' => $this->barber->id,
            'inicia_en' => '2026-12-07T11:00:00-05:00',
        ])->assertCreated()->assertJsonPath('data.status', 'confirmed');

        $this->withToken($token)->postJson('/api/v1/citas', [
            'servicio_id' => $this->service->id,
            'barbero_id' => $this->barber->id,
            'inicia_en' => '2026-12-07T11:00:00-05:00',
        ])->assertUnprocessable()->assertJsonValidationErrors('inicia_en');

        $this->withToken($token)->postJson('/api/v1/dispositivos', ['token' => 'fcm-abc', 'platform' => 'android'])->assertCreated();
        $this->withToken($token)->getJson('/api/v1/citas')->assertOk()->assertJsonCount(1, 'data');
    }
}
