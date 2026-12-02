<?php

namespace Tests\Feature;

use App\Models\User;
use App\Filament\Auth\SecureLogin;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_panels_require_authentication_and_role(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/psychologist')->assertRedirect('/psychologist/login');
        $this->get('/client')->assertRedirect('/client/login');
        $client = User::create(['name' => 'Client', 'email' => 'client@example.test', 'password' => 'password123', 'role' => 'client', 'is_active' => true]);
        $this->actingAs($client)->get('/admin')->assertForbidden();
        $this->get('/psychologist')->assertForbidden();
    }

    public function test_unenrolled_counselor_must_set_up_mfa_before_using_plain_routes(): void
    {
        $psychologist = User::create(['name' => 'Counselor', 'email' => 'psych@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $this->actingWithoutMfa($psychologist)->get('/psychologist/calendar')->assertRedirect(route('filament.psychologist.auth.multi-factor-authentication.set-up-required'));
        $this->get('/psychologist')->assertRedirect(route('filament.psychologist.auth.multi-factor-authentication.set-up-required'));
        $this->get(route('filament.psychologist.auth.multi-factor-authentication.set-up-required'))->assertOk();
    }

    public function test_existing_session_without_verified_second_factor_is_logged_out(): void
    {
        $psychologist = User::create(['name' => 'Counselor', 'email' => 'psych@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $psychologist->saveAppAuthenticationSecret('TESTSECRET234567');
        $this->actingWithoutMfa($psychologist)->get('/psychologist/calendar')->assertRedirect('/psychologist/login');
        $this->assertGuest();
        $this->actingAs($psychologist)->get('/psychologist/calendar')->assertOk();
        $this->actingAs($psychologist)->get('/psychologist')->assertOk();
        $psychologist->saveAppAuthenticationSecret('DIFFERENTSECRET234');
        $this->get('/psychologist/calendar')->assertRedirect('/psychologist/login');
        $this->assertGuest();
    }
    public function test_login_requires_valid_totp_before_session_is_verified(): void
    {
        $psychologist = User::create(['name' => 'Counselor', 'email' => 'psych@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $secret = app(Google2FA::class)->generateSecretKey();
        $psychologist->saveAppAuthenticationSecret($secret);
        Filament::setCurrentPanel(Filament::getPanel('psychologist'));
        $login = Livewire::test(SecureLogin::class)->set('data.email', $psychologist->email)->set('data.password', 'password123')->call('authenticate');
        $this->assertGuest();
        $login->set('data.multiFactor.app.code', '000000')->call('authenticate')->assertHasErrors();
        $this->assertGuest();
        $code = app(Google2FA::class)->getCurrentOtp($secret);
        $login->set('data.multiFactor.app.code', $code)->call('authenticate')->assertHasNoErrors();
        $this->assertAuthenticatedAs($psychologist);
        $this->get('/psychologist/calendar')->assertOk();
    }

    public function test_inactive_account_cannot_use_plain_routes(): void
    {
        $client = User::create(['name' => 'Client', 'email' => 'inactive@example.test', 'password' => 'password123', 'role' => 'client', 'is_active' => false]);
        $this->actingAs($client)->get('/appointments')->assertRedirect('/client/login');
        $this->assertGuest();
    }

}
