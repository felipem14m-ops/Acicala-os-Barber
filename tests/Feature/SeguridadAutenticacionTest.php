<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class SeguridadAutenticacionTest extends TestCase
{
    use RefreshDatabase;

    private function registration(array $overrides = []): array
    {
        return [
            'name' => 'Laura Pérez', 'email' => 'Laura@Ejemplo.co', 'phone' => '300 123 4567',
            'password' => 'Barberia2026x', 'password_confirmation' => 'Barberia2026x', 'data_consent' => true,
            ...$overrides,
        ];
    }

    public function test_registration_stores_consent_and_normalizes_data(): void
    {
        $this->post(route('register'), $this->registration())->assertSessionHasNoErrors();

        $user = Usuario::sole();
        $this->assertSame('laura@ejemplo.co', $user->email);
        $this->assertSame('3001234567', $user->phone);
        $this->assertNotNull($user->consentimiento_datos_en);
        $this->assertNotSame('Barberia2026x', $user->password);
        $this->assertTrue(Hash::check('Barberia2026x', $user->password));
    }

    public function test_registration_requires_data_consent(): void
    {
        $this->post(route('register'), $this->registration(['data_consent' => false]))->assertSessionHasErrors('data_consent');
        $this->assertDatabaseCount('usuarios', 0);
    }

    public function test_password_policy_rejects_weak_passwords(): void
    {
        foreach (['corta1A', 'sinmayusculas123', 'SINMINUSCULAS123', 'SinNumerosAqui', 'LauraPerez2026x'] as $weak) {
            $this->post(route('register'), $this->registration(['password' => $weak, 'password_confirmation' => $weak]))
                ->assertSessionHasErrors('password');
        }
        $this->assertDatabaseCount('usuarios', 0);
    }

    public function test_login_is_locked_after_repeated_failures_with_a_generic_message(): void
    {
        $user = Usuario::factory()->create(['email' => 'cliente@x.co']);

        $this->post(route('login'), ['email' => 'nadie@x.co', 'password' => 'Incorrecta123'])
            ->assertSessionHasErrors(['email' => 'Correo o contraseña incorrectos.']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), ['email' => $user->email, 'password' => 'Incorrecta123']);
        }

        // Ni con la contraseña correcta entra mientras dura el bloqueo.
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString('Demasiados intentos', session('errors')->first('email'));
    }

    public function test_reset_link_response_does_not_reveal_if_email_exists(): void
    {
        Notification::fake();
        $user = Usuario::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();
        $this->post(route('password.email'), ['email' => 'no-existe@x.co'])->assertSessionHasNoErrors();

        Notification::assertSentTo($user, ResetPassword::class);
        Notification::assertSentTimes(ResetPassword::class, 1);
    }

    public function test_password_is_reset_with_a_valid_token_and_other_sessions_are_revoked(): void
    {
        $user = Usuario::factory()->create();
        $user->createToken('celular');
        $token = Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email, 'password' => 'NuevaClave2026', 'password_confirmation' => 'NuevaClave2026',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NuevaClave2026', $user->fresh()->password));
        $this->assertCount(0, $user->tokens()->get());

        // El enlace es de un solo uso.
        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email, 'password' => 'OtraClave20266', 'password_confirmation' => 'OtraClave20266',
        ])->assertSessionHasErrors('email');
    }

    public function test_privacy_policy_is_public(): void
    {
        $this->get(route('privacy'))->assertOk();
    }
}
