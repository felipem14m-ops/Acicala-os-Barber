<?php

namespace Tests\Feature;

use App\Enums\EstadoCita;
use App\Models\Barbero;
use App\Models\Cita;
use App\Models\PagoBarbero;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/** API v1 por módulos para la app Flutter. */
class ModulosApiTest extends TestCase
{
    use RefreshDatabase;

    private Barbero $barber;

    private Servicio $service;

    private Usuario $client;

    private Usuario $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        // Lunes 7 de diciembre de 2026, 8:00 a.m.
        $this->travelTo(Carbon::parse('2026-12-07 08:00:00'));

        $this->service = Servicio::factory()->create(['duracion_minutos' => 30, 'price' => 25000]);
        $this->barber = Barbero::factory()->withDefaultSchedule()->create();
        $this->barber->services()->attach($this->service);
        $this->client = Usuario::factory()->create();
        $this->admin = Usuario::factory()->admin()->create();
    }

    private function completedAppointment(): Cita
    {
        return Cita::factory()->create([
            'cliente_id' => $this->client->id,
            'barbero_id' => $this->barber->id,
            'servicio_id' => $this->service->id,
            'inicia_en' => now()->subDay()->setTime(10, 0),
            'termina_en' => now()->subDay()->setTime(10, 30),
            'status' => EstadoCita::Completed,
        ]);
    }

    public function test_catalog_module_is_public(): void
    {
        $this->getJson('/api/v1/inicio')->assertOk()->assertJsonCount(1, 'services')->assertJsonCount(1, 'barbers');
        $this->getJson('/api/v1/configuracion')->assertOk()->assertJsonStructure(['cancellation_limit_hours', 'booking_horizon_days']);
        $this->getJson("/api/v1/barberos/{$this->barber->id}")->assertOk()->assertJsonPath('data.id', $this->barber->id);
        $this->getJson("/api/v1/barberos/{$this->barber->id}/resenas")->assertOk();
    }

    public function test_inactive_barber_profile_is_hidden(): void
    {
        $this->barber->update(['activo' => false]);

        $this->getJson("/api/v1/barberos/{$this->barber->id}")->assertNotFound();
    }

    public function test_account_module_updates_profile_and_logs_out_everywhere(): void
    {
        $token = $this->postJson('/api/v1/autenticacion/iniciar-sesion', ['email' => $this->client->email, 'password' => 'password'])->json('token');

        $this->withToken($token)->getJson('/api/v1/cuenta')->assertOk()->assertJsonPath('stats.visits', 0);
        $this->withToken($token)->putJson('/api/v1/cuenta', ['name' => 'Nuevo Nombre', 'phone' => '3001234567'])
            ->assertOk()->assertJsonPath('data.name', 'Nuevo Nombre');

        $this->withToken($token)->postJson('/api/v1/autenticacion/cerrar-sesiones')->assertOk();
        $this->assertSame(0, $this->client->tokens()->count());
    }

    public function test_client_books_cancels_and_reviews(): void
    {
        $this->actingAs($this->client, 'sanctum');

        $id = $this->postJson('/api/v1/citas', [
            'barbero_id' => $this->barber->id, 'servicio_id' => $this->service->id, 'inicia_en' => '2026-12-08 10:00:00',
        ])->assertCreated()->json('data.id');

        $this->patchJson("/api/v1/citas/{$id}/cancelar", ['reason' => 'Viaje'])
            ->assertOk()->assertJsonPath('data.status', 'cancelled');

        $done = $this->completedAppointment();
        $this->postJson("/api/v1/citas/{$done->id}/calificar", ['rating' => 5, 'comment' => 'Excelente'])->assertCreated();
        $this->postJson("/api/v1/citas/{$done->id}/calificar", ['rating' => 4])->assertForbidden();
    }

    public function test_notifications_module_marks_all_as_read(): void
    {
        $this->client->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => 'test', 'data' => ['title' => 'Hola'],
        ]);
        $this->actingAs($this->client, 'sanctum');

        $this->getJson('/api/v1/notificaciones/no-leidas')->assertJsonPath('unread', 1);
        $this->patchJson('/api/v1/notificaciones/leer-todas')->assertOk();
        $this->getJson('/api/v1/notificaciones/no-leidas')->assertJsonPath('unread', 0);
    }

    public function test_barber_module_dashboard_schedule_and_blocked_days(): void
    {
        $this->actingAs($this->barber->user, 'sanctum');

        $this->getJson('/api/v1/barbero/panel')->assertOk()->assertJsonStructure(['stats', 'upcoming', 'toClose']);
        $this->getJson('/api/v1/barbero/ganancias?month=2026-12')->assertOk()->assertJsonPath('month', '2026-12');
        $this->getJson('/api/v1/barbero/horario')->assertOk()->assertJsonStructure(['days', 'blocked_days']);

        $this->postJson('/api/v1/barbero/dias-bloqueados', ['date' => '2026-12-10', 'reason' => 'Curso'])
            ->assertCreated()->assertJsonPath('blocked_days.0.date', '2026-12-10');
    }

    public function test_barber_marks_appointment_status(): void
    {
        $appointment = Cita::factory()->create([
            'barbero_id' => $this->barber->id, 'cliente_id' => $this->client->id,
            'inicia_en' => now()->subHour(), 'termina_en' => now()->subMinutes(30),
        ]);

        $this->actingAs($this->barber->user, 'sanctum')
            ->patchJson("/api/v1/citas/{$appointment->id}/estado", ['status' => 'completed'])
            ->assertOk()->assertJsonPath('data.status', 'completed');
    }

    public function test_role_modules_are_restricted(): void
    {
        $this->getJson('/api/v1/citas')->assertUnauthorized();

        $this->actingAs($this->client, 'sanctum');

        $this->getJson('/api/v1/barbero/panel')->assertForbidden();
        $this->getJson('/api/v1/admin/panel')->assertForbidden();
        $this->getJson('/api/v1/reportes')->assertForbidden();
    }

    public function test_admin_manages_users_with_business_rules(): void
    {
        $this->actingAs($this->admin, 'sanctum');

        $this->getJson('/api/v1/admin/usuarios?role=barber')->assertOk()->assertJsonCount(1, 'data');
        $this->patchJson("/api/v1/admin/usuarios/{$this->admin->id}/estado")->assertUnprocessable();

        $this->completedAppointment();
        $this->deleteJson("/api/v1/admin/usuarios/{$this->client->id}")->assertUnprocessable();
        $this->assertModelExists($this->client);

        $this->patchJson("/api/v1/admin/usuarios/{$this->client->id}/estado")->assertOk()->assertJsonPath('data.activo', false);
    }

    public function test_admin_changes_commission_and_registers_payout(): void
    {
        $this->completedAppointment();
        $this->actingAs($this->admin, 'sanctum');

        $this->patchJson("/api/v1/admin/barberos/{$this->barber->id}/comision", ['porcentaje_comision' => 60])
            ->assertOk()->assertJsonPath('data.porcentaje_comision', 60);

        $this->getJson('/api/v1/admin/pagos')->assertOk()->assertJsonPath('totals.pending.monto_barbero', 15000);

        $this->postJson('/api/v1/admin/pagos', [
            'barbero_id' => $this->barber->id, 'until' => '2026-12-07', 'method' => array_key_first(PagoBarbero::METHODS),
        ])->assertCreated();
    }

    public function test_barber_report_only_shows_own_numbers(): void
    {
        $other = Barbero::factory()->create();

        $this->actingAs($this->barber->user, 'sanctum')
            ->getJson("/api/v1/reportes?barbero_id={$other->id}")
            ->assertOk()->assertJsonPath('scope', 'barber')->assertJsonPath('filters.barbero_id', $this->barber->id);
    }
}
