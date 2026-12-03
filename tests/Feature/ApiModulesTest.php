<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BarberPayout;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/** API v1 por módulos para la app Flutter. */
class ApiModulesTest extends TestCase
{
    use RefreshDatabase;

    private Barber $barber;

    private Service $service;

    private User $client;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        // Lunes 7 de diciembre de 2026, 8:00 a.m.
        $this->travelTo(Carbon::parse('2026-12-07 08:00:00'));

        $this->service = Service::factory()->create(['duration_minutes' => 30, 'price' => 25000]);
        $this->barber = Barber::factory()->withDefaultSchedule()->create();
        $this->barber->services()->attach($this->service);
        $this->client = User::factory()->create();
        $this->admin = User::factory()->admin()->create();
    }

    private function completedAppointment(): Appointment
    {
        return Appointment::factory()->create([
            'client_id' => $this->client->id,
            'barber_id' => $this->barber->id,
            'service_id' => $this->service->id,
            'starts_at' => now()->subDay()->setTime(10, 0),
            'ends_at' => now()->subDay()->setTime(10, 30),
            'status' => AppointmentStatus::Completed,
        ]);
    }

    public function test_catalog_module_is_public(): void
    {
        $this->getJson('/api/v1/home')->assertOk()->assertJsonCount(1, 'services')->assertJsonCount(1, 'barbers');
        $this->getJson('/api/v1/config')->assertOk()->assertJsonStructure(['cancellation_limit_hours', 'booking_horizon_days']);
        $this->getJson("/api/v1/barbers/{$this->barber->id}")->assertOk()->assertJsonPath('data.id', $this->barber->id);
        $this->getJson("/api/v1/barbers/{$this->barber->id}/reviews")->assertOk();
    }

    public function test_inactive_barber_profile_is_hidden(): void
    {
        $this->barber->update(['is_active' => false]);

        $this->getJson("/api/v1/barbers/{$this->barber->id}")->assertNotFound();
    }

    public function test_account_module_updates_profile_and_logs_out_everywhere(): void
    {
        $token = $this->postJson('/api/v1/auth/login', ['email' => $this->client->email, 'password' => 'password'])->json('token');

        $this->withToken($token)->getJson('/api/v1/account')->assertOk()->assertJsonPath('stats.visits', 0);
        $this->withToken($token)->putJson('/api/v1/account', ['name' => 'Nuevo Nombre', 'phone' => '3001234567'])
            ->assertOk()->assertJsonPath('data.name', 'Nuevo Nombre');

        $this->withToken($token)->postJson('/api/v1/auth/logout-all')->assertOk();
        $this->assertSame(0, $this->client->tokens()->count());
    }

    public function test_client_books_cancels_and_reviews(): void
    {
        $this->actingAs($this->client, 'sanctum');

        $id = $this->postJson('/api/v1/appointments', [
            'barber_id' => $this->barber->id, 'service_id' => $this->service->id, 'starts_at' => '2026-12-08 10:00:00',
        ])->assertCreated()->json('data.id');

        $this->patchJson("/api/v1/appointments/{$id}/cancel", ['reason' => 'Viaje'])
            ->assertOk()->assertJsonPath('data.status', 'cancelled');

        $done = $this->completedAppointment();
        $this->postJson("/api/v1/appointments/{$done->id}/review", ['rating' => 5, 'comment' => 'Excelente'])->assertCreated();
        $this->postJson("/api/v1/appointments/{$done->id}/review", ['rating' => 4])->assertForbidden();
    }

    public function test_notifications_module_marks_all_as_read(): void
    {
        $this->client->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => 'test', 'data' => ['title' => 'Hola'],
        ]);
        $this->actingAs($this->client, 'sanctum');

        $this->getJson('/api/v1/notifications/unread-count')->assertJsonPath('unread', 1);
        $this->patchJson('/api/v1/notifications/read-all')->assertOk();
        $this->getJson('/api/v1/notifications/unread-count')->assertJsonPath('unread', 0);
    }

    public function test_barber_module_dashboard_schedule_and_blocked_days(): void
    {
        $this->actingAs($this->barber->user, 'sanctum');

        $this->getJson('/api/v1/barber/dashboard')->assertOk()->assertJsonStructure(['stats', 'upcoming', 'toClose']);
        $this->getJson('/api/v1/barber/earnings?month=2026-12')->assertOk()->assertJsonPath('month', '2026-12');
        $this->getJson('/api/v1/barber/schedule')->assertOk()->assertJsonStructure(['days', 'blocked_days']);

        $this->postJson('/api/v1/barber/blocked-days', ['date' => '2026-12-10', 'reason' => 'Curso'])
            ->assertCreated()->assertJsonPath('blocked_days.0.date', '2026-12-10');
    }

    public function test_barber_marks_appointment_status(): void
    {
        $appointment = Appointment::factory()->create([
            'barber_id' => $this->barber->id, 'client_id' => $this->client->id,
            'starts_at' => now()->subHour(), 'ends_at' => now()->subMinutes(30),
        ]);

        $this->actingAs($this->barber->user, 'sanctum')
            ->patchJson("/api/v1/appointments/{$appointment->id}/status", ['status' => 'completed'])
            ->assertOk()->assertJsonPath('data.status', 'completed');
    }

    public function test_role_modules_are_restricted(): void
    {
        $this->getJson('/api/v1/appointments')->assertUnauthorized();

        $this->actingAs($this->client, 'sanctum');

        $this->getJson('/api/v1/barber/dashboard')->assertForbidden();
        $this->getJson('/api/v1/admin/dashboard')->assertForbidden();
        $this->getJson('/api/v1/reports')->assertForbidden();
    }

    public function test_admin_manages_users_with_business_rules(): void
    {
        $this->actingAs($this->admin, 'sanctum');

        $this->getJson('/api/v1/admin/users?role=barber')->assertOk()->assertJsonCount(1, 'data');
        $this->patchJson("/api/v1/admin/users/{$this->admin->id}/toggle")->assertUnprocessable();

        $this->completedAppointment();
        $this->deleteJson("/api/v1/admin/users/{$this->client->id}")->assertUnprocessable();
        $this->assertModelExists($this->client);

        $this->patchJson("/api/v1/admin/users/{$this->client->id}/toggle")->assertOk()->assertJsonPath('data.is_active', false);
    }

    public function test_admin_changes_commission_and_registers_payout(): void
    {
        $this->completedAppointment();
        $this->actingAs($this->admin, 'sanctum');

        $this->patchJson("/api/v1/admin/barbers/{$this->barber->id}/commission", ['commission_rate' => 60])
            ->assertOk()->assertJsonPath('data.commission_rate', 60);

        $this->getJson('/api/v1/admin/payments')->assertOk()->assertJsonPath('totals.pending.barber_amount', 15000);

        $this->postJson('/api/v1/admin/payments', [
            'barber_id' => $this->barber->id, 'until' => '2026-12-07', 'method' => array_key_first(BarberPayout::METHODS),
        ])->assertCreated();
    }

    public function test_barber_report_only_shows_own_numbers(): void
    {
        $other = Barber::factory()->create();

        $this->actingAs($this->barber->user, 'sanctum')
            ->getJson("/api/v1/reports?barber_id={$other->id}")
            ->assertOk()->assertJsonPath('scope', 'barber')->assertJsonPath('filters.barber_id', $this->barber->id);
    }
}
