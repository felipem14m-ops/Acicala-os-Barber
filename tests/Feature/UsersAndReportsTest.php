<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class UsersAndReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create(['name' => 'Admin Jefe']);
    }

    // ---------------- Usuarios ----------------

    public function test_admin_lists_and_searches_users(): void
    {
        User::factory()->create(['name' => 'Pedro Pérez', 'email' => 'pedro@x.co']);
        User::factory()->create(['name' => 'María López']);
        Barber::factory()->create();

        $this->actingAs($this->admin)->get(route('admin.users.index', ['q' => 'pedro']))
            ->assertInertia(fn (Assert $p) => $p->component('Admin/Users')
                ->has('users.data', 1)->where('users.data.0.email', 'pedro@x.co'));

        $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'barber']))
            ->assertInertia(fn (Assert $p) => $p->has('users.data', 1)->where('users.data.0.role', 'barber'));
    }

    public function test_only_admin_can_manage_users(): void
    {
        $client = User::factory()->create();
        $this->actingAs($client)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($client)->put(route('admin.users.update', $client), ['name' => 'x', 'email' => $client->email, 'role' => 'admin'])->assertForbidden();
        $this->assertSame('client', $client->fresh()->role->value);
    }

    public function test_admin_creates_barber_user_with_profile(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Nuevo Barbero', 'email' => 'nb@x.co', 'role' => 'barber', 'is_active' => true, 'password' => 'ClaveSegura2026',
        ])->assertSessionHasNoErrors();

        $user = User::where('email', 'nb@x.co')->sole();
        $this->assertTrue($user->isBarber());
        $this->assertNotNull($user->barber);
        $this->assertFalse($user->barber->is_active); // espera servicios y activación
    }

    public function test_changing_role_from_barber_deactivates_barber_profile(): void
    {
        $barber = Barber::factory()->create();

        $this->actingAs($this->admin)->put(route('admin.users.update', $barber->user), [
            'name' => $barber->user->name, 'email' => $barber->user->email, 'role' => 'client', 'is_active' => true,
        ])->assertSessionHasNoErrors();

        $this->assertFalse($barber->fresh()->is_active);
    }

    public function test_admin_cannot_demote_or_deactivate_self(): void
    {
        $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), [
            'name' => 'Admin', 'email' => $this->admin->email, 'role' => 'client', 'is_active' => false,
        ])->assertSessionHasErrors(['role', 'is_active']);

        $this->actingAs($this->admin)->patch(route('admin.users.toggle', $this->admin));
        $this->assertTrue($this->admin->fresh()->is_active);
        $this->assertTrue($this->admin->fresh()->isAdmin());
    }

    public function test_deactivated_user_is_logged_out_and_cannot_login(): void
    {
        $client = User::factory()->create();
        $token = $client->createToken('flutter')->plainTextToken;

        $this->actingAs($this->admin)->patch(route('admin.users.toggle', $client))->assertSessionHasNoErrors();
        $this->assertFalse($client->fresh()->is_active);
        $this->assertSame(0, $client->tokens()->count()); // se cerró la sesión de la app

        // Sesión web abierta: se cierra en la siguiente petición
        $this->actingAs($client->fresh())->get(route('appointments.index'))->assertRedirect(route('login'));

        auth()->logout();
        $this->post(route('login'), ['email' => $client->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->postJson('/api/v1/auth/login', ['email' => $client->email, 'password' => 'password'])->assertUnprocessable();
        $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_deactivated_barber_disappears_from_public_list(): void
    {
        $barber = Barber::factory()->create();
        $this->actingAs($this->admin)->patch(route('admin.users.toggle', $barber->user));

        auth()->logout();
        $this->get(route('barbers.index'))->assertInertia(fn (Assert $p) => $p->has('barbers', 0));
        $this->get(route('barbers.show', $barber))->assertNotFound();
    }

    // ---------------- Reportes ----------------

    private function seedReport(): array
    {
        $this->travelTo(Carbon::parse('2026-11-20 20:00:00'));
        $cut = Service::factory()->create(['name' => 'Corte', 'price' => 25000]);
        $beard = Service::factory()->create(['name' => 'Barba', 'price' => 15000]);
        $carlos = Barber::factory()->create();
        $juan = Barber::factory()->create();
        $ana = User::factory()->create(['name' => 'Ana Ruiz']);
        $leo = User::factory()->create(['name' => 'Leo Díaz']);

        $mk = function (Barber $b, Service $s, User $c, string $at, AppointmentStatus $st) {
            $start = Carbon::parse($at);

            return Appointment::factory()->create([
                'barber_id' => $b->id, 'service_id' => $s->id, 'client_id' => $c->id, 'price' => $s->price,
                'starts_at' => $start, 'ends_at' => $start->copy()->addMinutes(30), 'status' => $st,
            ]);
        };

        $a1 = $mk($carlos, $cut, $ana, '2026-11-03 10:00', AppointmentStatus::Completed);
        $mk($carlos, $cut, $ana, '2026-11-10 10:00', AppointmentStatus::Completed);
        $mk($carlos, $beard, $leo, '2026-11-10 11:00', AppointmentStatus::Completed);
        $mk($juan, $cut, $leo, '2026-11-12 15:00', AppointmentStatus::Completed);
        $mk($juan, $cut, $leo, '2026-11-13 15:00', AppointmentStatus::NoShow);
        $mk($juan, $beard, $ana, '2026-11-14 16:00', AppointmentStatus::Cancelled);
        $mk($carlos, $cut, $leo, '2026-10-30 10:00', AppointmentStatus::Completed); // fuera del período
        $a1->review()->create(['client_id' => $ana->id, 'barber_id' => $carlos->id, 'rating' => 5]);

        return compact('carlos', 'juan');
    }

    public function test_report_numbers_are_correct(): void
    {
        $this->seedReport();

        $this->actingAs($this->admin)->get(route('admin.reports.index', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertInertia(fn (Assert $p) => $p->component('Reports/Index')
                ->where('report.summary.income', 90000)          // 25+25+15+25 mil
                ->where('report.summary.appointments', 6)
                ->where('report.summary.completed', 4)
                ->where('report.summary.cancelled', 1)
                ->where('report.summary.no_show', 1)
                ->where('report.summary.avg_ticket', 22500)
                ->where('report.summary.lost_income', 25000)
                ->where('report.summary.rating', 5)
                ->where('report.income_series.group', 'day')
                ->has('report.income_series.points', 30)
                ->where('report.top_services.0.service', 'Corte')
                ->where('report.top_services.0.count', 3)
                ->where('report.top_services.0.income', 75000)
                ->where('report.by_barber.0.income', 65000)       // Carlos primero
                ->where('report.by_barber.0.cuts', 3)
                ->where('report.by_barber.1.no_show', 1)
                ->where('report.frequent_clients.0.visits', 2)
                ->where('report.by_status', fn ($rows) => collect($rows)->firstWhere('status', 'no_show')['count'] === 1));
    }

    public function test_report_filters_by_barber(): void
    {
        ['juan' => $juan] = $this->seedReport();

        $this->actingAs($this->admin)->get(route('admin.reports.index', ['from' => '2026-11-01', 'to' => '2026-11-30', 'barber_id' => $juan->id]))
            ->assertInertia(fn (Assert $p) => $p
                ->where('report.summary.income', 25000)
                ->where('report.summary.appointments', 3)
                ->has('report.by_barber', 1));
    }

    public function test_report_rejects_invalid_dates_and_non_admins(): void
    {
        $this->actingAs($this->admin)->get(route('admin.reports.index', ['from' => '2026-11-30', 'to' => '2026-11-01']))
            ->assertSessionHasErrors('to');
        $this->actingAs($this->admin)->get(route('admin.reports.index', ['from' => 'xx']))
            ->assertSessionHasErrors('from');
        $this->actingAs(User::factory()->create())->get(route('admin.reports.pdf'))->assertForbidden();
        $this->actingAs(Barber::factory()->create()->user)->get(route('admin.reports.excel'))->assertForbidden();
    }

    public function test_exports_pdf(): void
    {
        $this->seedReport();

        $response = $this->actingAs($this->admin)->get(route('admin.reports.pdf', ['from' => '2026-11-01', 'to' => '2026-11-30']));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('reporte-acicalaos-20261101-20261130.pdf', $response->headers->get('Content-Disposition'));
    }

    public function test_exports_excel_with_all_sheets(): void
    {
        $this->seedReport();

        $response = $this->actingAs($this->admin)->get(route('admin.reports.excel', ['from' => '2026-11-01', 'to' => '2026-11-30']));
        $response->assertOk();

        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($file, $response->streamedContent());
        $book = IOFactory::load($file);
        unlink($file);

        $this->assertSame(
            ['Resumen', 'Ingresos', 'Barberos', 'Servicios', 'Estados', 'Clientes', 'Días y horas', 'Calificaciones', 'Productos', 'Vendedores', 'Movimientos'],
            $book->getSheetNames(),
        );
        $this->assertSame(90000, (int) $book->getSheetByName('Resumen')->getCell('B5')->getValue());
        $this->assertSame('Corte', $book->getSheetByName('Servicios')->getCell('A5')->getValue());
        $this->assertSame(90000, (int) $book->getSheetByName('Ingresos')->getCell('C35')->getCalculatedValue()); // fila TOTAL
    }

    public function test_users_list_is_paginated_with_selectable_page_size(): void
    {
        User::factory()->count(30)->create();

        $this->actingAs($this->admin)->get(route('admin.users.index'))
            ->assertInertia(fn ($page) => $page->has('users.data', 12)->where('filters.per_page', 12));
        $this->actingAs($this->admin)->get(route('admin.users.index', ['per_page' => 24, 'page' => 1]))
            ->assertInertia(fn ($page) => $page->has('users.data', 24)->where('filters.per_page', 24));
        $this->actingAs($this->admin)->get(route('admin.users.index', ['per_page' => 7]))->assertSessionHasErrors('per_page');
    }
}
