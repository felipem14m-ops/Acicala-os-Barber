<?php

namespace Tests\Feature;

use App\Enums\EstadoCita;
use App\Models\Barbero;
use App\Models\Cita;
use App\Models\ItemPortafolio;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Seguridad/privacidad, foto y portafolio del barbero, vitrina pública y calificaciones. */
class PerfilesYResenasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('public');
    }

    private function completedAppointment(array $attrs = []): Cita
    {
        return Cita::factory()->create(['status' => EstadoCita::Completed, ...$attrs]);
    }

    // --- Privacidad de citas ---

    public function test_client_only_sees_own_appointments(): void
    {
        $mine = Cita::factory()->create();
        Cita::factory()->count(2)->create(); // de otros clientes

        $this->actingAs($mine->client)->get(route('appointments.index'))
            ->assertInertia(fn (Assert $page) => $page->component('Citas/Listado')
                ->has('appointments', 1)
                ->where('appointments.0.id', $mine->id));
    }

    public function test_appointments_include_the_service_name(): void
    {
        $mine = Cita::factory()->create();

        // El servicio llega plano (sin envoltura "data"): la vista usa appointment.service.name.
        $this->actingAs($mine->client)->get(route('appointments.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('appointments.0.service.name', $mine->service->name)
                ->missing('appointments.0.service.data'));
    }

    public function test_barber_cannot_mark_another_barbers_appointment(): void
    {
        $appointment = Cita::factory()->create();
        $otherBarber = Barbero::factory()->create();

        $this->actingAs($otherBarber->user)
            ->patch(route('appointments.status', $appointment), ['status' => 'completed'])
            ->assertForbidden();
    }

    public function test_api_client_cannot_read_someone_elses_appointment(): void
    {
        $appointment = Cita::factory()->create();
        $intruder = Usuario::factory()->create();

        $this->actingAs($intruder, 'sanctum')
            ->getJson("/api/v1/citas/{$appointment->id}")
            ->assertForbidden();
    }

    public function test_cannot_book_with_inactive_barber(): void
    {
        $service = Servicio::factory()->create();
        $barber = Barbero::factory()->withDefaultSchedule()->create(['activo' => false]);
        $barber->services()->attach($service);

        $this->actingAs(Usuario::factory()->create())
            ->post(route('booking.store'), [
                'servicio_id' => $service->id,
                'barbero_id' => $barber->id,
                'inicia_en' => now()->addDays(2)->setTime(10, 0)->toIso8601String(),
            ])
            ->assertSessionHasErrors('barbero_id');

        $this->assertDatabaseCount('citas', 0);
    }

    public function test_public_barber_data_hides_contact_info(): void
    {
        $barber = Barbero::factory()->create();

        $this->get(route('barbers.show', $barber))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Barberos/Detalle')
                ->where('barber.name', $barber->user->name)
                ->missing('barber.email')
                ->missing('barber.phone'));
    }

    public function test_inactive_barber_profile_is_not_found(): void
    {
        $barber = Barbero::factory()->create(['activo' => false]);

        $this->get(route('barbers.show', $barber))->assertNotFound();
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get(route('home'))
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_weak_passwords_are_rejected_on_register(): void
    {
        $this->post(route('register'), [
            'name' => 'Ana', 'email' => 'ana@test.co', 'phone' => '3000000000',
            'password' => 'aaaaaaaa', 'password_confirmation' => 'aaaaaaaa',
        ])->assertSessionHasErrors('password');
    }

    // --- Foto del barbero (admin) ---

    public function test_admin_uploads_barber_photo(): void
    {
        $admin = Usuario::factory()->admin()->create();
        $barber = Barbero::factory()->create();

        $this->actingAs($admin)->post(route('admin.barbers.update', $barber), [
            '_method' => 'put',
            'name' => $barber->user->name,
            'email' => $barber->user->email,
            'activo' => true,
            'photo' => UploadedFile::fake()->image('foto.jpg', 400, 400),
        ])->assertSessionHasNoErrors();

        $path = $barber->fresh()->ruta_foto;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
        $this->assertStringNotContainsString('foto.jpg', $path); // nombre aleatorio
    }

    public function test_svg_or_non_images_are_rejected(): void
    {
        $admin = Usuario::factory()->admin()->create();
        $barber = Barbero::factory()->create();

        $this->actingAs($admin)->post(route('admin.barbers.update', $barber), [
            '_method' => 'put',
            'name' => $barber->user->name,
            'email' => $barber->user->email,
            'photo' => UploadedFile::fake()->create('x.svg', 10, 'image/svg+xml'),
        ])->assertSessionHasErrors('photo');
    }

    // --- Perfil y portafolio del barbero ---

    public function test_barber_edits_own_profile_and_uploads_portfolio(): void
    {
        $barber = Barbero::factory()->create();

        $this->actingAs($barber->user)->post(route('barber.profile.update'), [
            'name' => 'Nuevo Nombre',
            'specialty' => 'Degradados',
            'anios_experiencia' => 7,
            'instagram' => '@cortes',
            'photo' => UploadedFile::fake()->image('yo.png', 300, 300),
        ])->assertSessionHasNoErrors();

        $barber->refresh();
        $this->assertSame('Nuevo Nombre', $barber->user->name);
        $this->assertSame('Degradados', $barber->specialty);
        $this->assertNotNull($barber->ruta_foto);

        $this->actingAs($barber->user)->post(route('barber.portfolio.store'), [
            'images' => [UploadedFile::fake()->image('a.jpg', 600, 600), UploadedFile::fake()->image('b.jpg', 600, 600)],
            'caption' => 'Fade bajo',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, $barber->portfolio()->count());
    }

    public function test_barber_cannot_delete_another_barbers_photo(): void
    {
        $owner = Barbero::factory()->create();
        $item = ItemPortafolio::create(['barbero_id' => $owner->id, 'ruta_imagen' => 'portfolio/1/x.jpg']);
        $intruder = Barbero::factory()->create();

        $this->actingAs($intruder->user)
            ->delete(route('barber.portfolio.destroy', $item))
            ->assertForbidden();

        $this->assertModelExists($item);
    }

    public function test_clients_cannot_reach_barber_profile_editor(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->get(route('barber.profile.edit'))
            ->assertForbidden();
    }

    public function test_public_profile_shows_portfolio_and_rating(): void
    {
        $appointment = $this->completedAppointment();
        $barber = $appointment->barber;
        ItemPortafolio::create(['barbero_id' => $barber->id, 'ruta_imagen' => 'portfolio/1/x.jpg', 'caption' => 'Fade']);
        $appointment->review()->create(['cliente_id' => $appointment->cliente_id, 'barbero_id' => $barber->id, 'rating' => 4]);

        $this->get(route('barbers.show', $barber))
            ->assertInertia(fn (Assert $page) => $page
                ->has('barber.portfolio', 1)
                ->where('barber.rating', 4)
                ->where('barber.reviews_count', 1)
                ->has('reviews', 1));

        $this->get(route('barbers.index'))
            ->assertInertia(fn (Assert $page) => $page->component('Barberos/Listado')->has('barbers', 1));
    }

    // --- Calificaciones ---

    public function test_client_rates_completed_appointment_once(): void
    {
        $appointment = $this->completedAppointment();

        $this->actingAs($appointment->client)
            ->post(route('appointments.review', $appointment), ['rating' => 5, 'comment' => 'Excelente'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('resenas', ['cita_id' => $appointment->id, 'rating' => 5, 'barbero_id' => $appointment->barbero_id]);

        // Segunda vez: prohibido
        $this->actingAs($appointment->client)
            ->post(route('appointments.review', $appointment), ['rating' => 1])
            ->assertForbidden();
    }

    public function test_cannot_rate_pending_or_someone_elses_appointment(): void
    {
        $pending = Cita::factory()->create();
        $this->actingAs($pending->client)
            ->post(route('appointments.review', $pending), ['rating' => 5])
            ->assertForbidden();

        $completed = $this->completedAppointment();
        $this->actingAs(Usuario::factory()->create())
            ->post(route('appointments.review', $completed), ['rating' => 5])
            ->assertForbidden();

        $this->actingAs(Usuario::factory()->admin()->create())
            ->post(route('appointments.review', $completed), ['rating' => 5])
            ->assertForbidden();

        $this->assertDatabaseCount('resenas', 0);
    }

    public function test_rating_must_be_between_one_and_five(): void
    {
        $appointment = $this->completedAppointment();

        $this->actingAs($appointment->client)
            ->post(route('appointments.review', $appointment), ['rating' => 9])
            ->assertSessionHasErrors('rating');
    }

    public function test_public_review_shows_only_short_client_name(): void
    {
        $client = Usuario::factory()->create(['name' => 'Laura Martínez Ruiz']);
        $appointment = $this->completedAppointment(['cliente_id' => $client->id]);
        $appointment->review()->create(['cliente_id' => $client->id, 'barbero_id' => $appointment->barbero_id, 'rating' => 5]);

        $this->get(route('barbers.show', $appointment->barber))
            ->assertInertia(fn (Assert $page) => $page->where('reviews.0.author', 'Laura M.'));
    }

    // --- Barbero sin ficha (rol cambiado a mano en la BD) ---

    public function test_barber_user_without_profile_gets_one_instead_of_error(): void
    {
        $user = Usuario::factory()->barber()->create();
        $this->assertNull($user->barber);

        $this->actingAs($user)->get(route('barber.agenda'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Barbero/Agenda')->where('profileActive', false));

        $barber = $user->fresh()->barber;
        $this->assertNotNull($barber);
        $this->assertFalse($barber->activo);          // no recibe reservas hasta que el admin lo active
        $this->assertSame(6, $barber->schedules()->count());

        $this->actingAs($user)->get(route('barber.schedule.edit'))->assertOk();
        $this->actingAs($user)->get(route('barber.profile.edit'))->assertOk();
        $this->actingAs($user->fresh(), 'sanctum')->getJson('/api/v1/barbero/agenda')->assertOk();
        $this->assertSame(1, Barbero::where('usuario_id', $user->id)->count());
    }

    public function test_invalid_agenda_date_does_not_break(): void
    {
        $barber = Barbero::factory()->create();

        $this->actingAs($barber->user)->get(route('barber.agenda', ['date' => 'xx']))->assertOk();
    }

    // --- Panel del barbero ---

    public function test_barber_dashboard_shows_only_own_cuts_and_earnings(): void
    {
        $this->travelTo(now()->setTime(18, 0));
        $barber = Barbero::factory()->create(['ruta_foto' => 'barbers/foto.jpg']);
        $service = Servicio::factory()->create();
        $make = fn (array $a) => Cita::factory()->create(['barbero_id' => $barber->id, 'servicio_id' => $service->id, ...$a]);

        $make(['status' => EstadoCita::Completed, 'price' => 25000, 'inicia_en' => today()->setTime(9, 0), 'termina_en' => today()->setTime(9, 30)]);
        $make(['status' => EstadoCita::Completed, 'price' => 15000, 'inicia_en' => today()->setTime(10, 0), 'termina_en' => today()->setTime(10, 30)]);
        $make(['status' => EstadoCita::Completed, 'price' => 30000, 'inicia_en' => today()->subDays(2)->setTime(9, 0), 'termina_en' => today()->subDays(2)->setTime(9, 30)]);
        $make(['status' => EstadoCita::Confirmed, 'inicia_en' => today()->addDay()->setTime(11, 0), 'termina_en' => today()->addDay()->setTime(11, 30)]);
        $make(['status' => EstadoCita::Confirmed, 'inicia_en' => today()->subDay()->setTime(11, 0), 'termina_en' => today()->subDay()->setTime(11, 30)]);
        // De otro barbero: no debe contarse
        Cita::factory()->create(['status' => EstadoCita::Completed, 'price' => 99000, 'inicia_en' => today()->setTime(9, 0)]);

        $this->actingAs($barber->user)->get(route('barber.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Barbero/Panel')
                ->where('barber.photo_url', fn ($url) => str_contains($url, 'barbers/foto.jpg'))
                ->where('stats.today_cuts', 2)
                // Ganancia del barbero = su comisión (50 % por defecto) de los cortes atendidos.
                ->where('stats.earnings_today', 20000)
                ->where('stats.earnings_total', 35000)
                ->where('stats.cuts_total', 3)
                ->has('daily', 14)
                ->where('daily.13.cuts', 2)
                ->where('daily.11.cuts', 1)
                ->has('upcoming', 1)
                ->has('toClose', 1));
    }

    public function test_barber_lands_on_dashboard_after_login(): void
    {
        $barber = Barbero::factory()->create();

        $this->post(route('login'), ['email' => $barber->user->email, 'password' => 'password'])
            ->assertRedirect(route('barber.dashboard'));
    }

    public function test_client_cannot_book_two_overlapping_appointments(): void
    {
        $this->travelTo(now()->next('Monday')->setTime(8, 0));
        $service = Servicio::factory()->create(['duracion_minutos' => 30]);
        [$a, $b] = Barbero::factory()->count(2)->withDefaultSchedule()->create();
        $a->services()->attach($service);
        $b->services()->attach($service);
        $client = Usuario::factory()->create();
        $start = now()->setTime(10, 0)->toIso8601String();

        $this->actingAs($client)->post(route('booking.store'), ['servicio_id' => $service->id, 'barbero_id' => $a->id, 'inicia_en' => $start])
            ->assertSessionHasNoErrors();
        $this->actingAs($client)->post(route('booking.store'), ['servicio_id' => $service->id, 'barbero_id' => $b->id, 'inicia_en' => $start])
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('citas', 1);
    }

    public function test_second_client_cannot_take_an_already_booked_slot(): void
    {
        $this->travelTo(now()->next('Monday')->setTime(8, 0));
        $service = Servicio::factory()->create(['duracion_minutos' => 30]);
        $barber = Barbero::factory()->withDefaultSchedule()->create();
        $barber->services()->attach($service);
        $payload = ['servicio_id' => $service->id, 'barbero_id' => $barber->id, 'inicia_en' => now()->setTime(10, 0)->toIso8601String()];

        $this->actingAs(Usuario::factory()->create())->post(route('booking.store'), $payload)->assertSessionHasNoErrors();
        $this->actingAs(Usuario::factory()->create())->post(route('booking.store'), $payload)->assertSessionHasErrors();

        $this->assertDatabaseCount('citas', 1);

        // La hora ya no se ofrece en la pantalla de reserva.
        $this->actingAs(Usuario::factory()->create())
            ->get(route('booking.create', ['servicio_id' => $service->id, 'barbero_id' => $barber->id, 'date' => now()->toDateString()]), [
                'X-Inertia' => 'true', 'X-Inertia-Partial-Component' => 'Reservas/Crear', 'X-Inertia-Partial-Data' => 'slots',
                'X-Inertia-Version' => Inertia::getVersion(),
            ])
            ->assertJson(fn ($json) => $json->where('props.slots', fn ($slots) => collect($slots)->doesntContain('label', '10:00 am')
                && collect($slots)->contains('label', '10:30 am'))->etc());
    }
}
