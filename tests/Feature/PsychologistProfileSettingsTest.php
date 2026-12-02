<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use App\Services\AppointmentBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PsychologistProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        return User::create(['name' => $email, 'email' => $email, 'password' => 'password123', 'role' => $role, 'is_active' => true]);
    }

    public function test_pausing_blocks_new_holds_without_changing_existing_appointment(): void
    {
        $psychologist = $this->user('psychologist', 'psych@example.test');
        $client = $this->user('client', 'client@example.test');
        $psychologist->psychologistProfile()->create(['verification_status' => 'approved', 'session_price' => 1000, 'session_duration_minutes' => 50]);
        $start = now()->addDays(2)->startOfDay()->addHours(10);
        $psychologist->availabilities()->create(['weekday' => $start->dayOfWeek, 'starts_at' => '09:00', 'ends_at' => '13:00', 'is_active' => true]);
        $existing = Appointment::create(['psychologist_id' => $psychologist->id, 'client_id' => $client->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHour(), 'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT']);
        $url = route('psychologist.profile-settings.accepting');
        $this->actingAs($client)->patch($url, ['accepting_clients' => 0])->assertForbidden();
        $this->actingAs($psychologist)->patch($url, ['accepting_clients' => 0])->assertRedirect();
        $this->assertSame('confirmed', $existing->fresh()->status);
        $this->assertFalse($psychologist->psychologistProfile()->first()->accepting_clients);
        $this->actingAs($client)->get(route('psychologists.index'))->assertSee('پذیرش نوبت متوقف است');
        $this->get(route('appointments.create', $psychologist))->assertNotFound();
        try {
            app(AppointmentBookingService::class)->hold($client, $psychologist->id, $start->copy()->addHours(2), (string) Str::uuid());
            $this->fail('A paused counselor must not accept new holds.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('starts_at', $exception->errors());
        }
        $this->actingAs($psychologist)->patch($url, ['accepting_clients' => 1])->assertRedirect();
        $this->assertTrue($psychologist->psychologistProfile()->first()->accepting_clients);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $psychologist->id, 'action' => 'profile.accepting_paused']);
    }

    public function test_session_gap_restricts_new_holds_without_modifying_existing_appointments(): void
    {
        $psychologist = $this->user('psychologist', 'gap@example.test');
        $client = $this->user('client', 'gap-client@example.test');
        $profile = $psychologist->psychologistProfile()->create(['verification_status' => 'approved', 'session_price' => 1000, 'session_duration_minutes' => 50]);
        $start = now()->addDays(3)->startOfDay()->addHours(10);
        $psychologist->availabilities()->create(['weekday' => $start->dayOfWeek, 'starts_at' => '08:00', 'ends_at' => '16:00', 'is_active' => true]);
        $existing = Appointment::create(['psychologist_id' => $psychologist->id, 'client_id' => $client->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addMinutes(50), 'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT']);
        $url = route('psychologist.profile-settings.session-gap');
        $this->actingAs($client)->patch($url, ['session_gap_minutes' => 20])->assertForbidden();
        $this->actingAs($psychologist)->patch($url, ['session_gap_minutes' => 121])->assertSessionHasErrors('session_gap_minutes');
        $this->patch($url, ['session_gap_minutes' => 20])->assertRedirect();
        $this->assertSame(20, (int) $profile->fresh()->session_gap_minutes);
        try {
            app(AppointmentBookingService::class)->hold($client, $psychologist->id, $start->copy()->addMinutes(60), (string) Str::uuid());
            $this->fail('A hold inside the gap must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame('این زمان قبلاً رزرو شده یا موقتاً نگه داشته شده است.', $exception->errors()['starts_at'][0]);
        }
        $hold = app(AppointmentBookingService::class)->hold($client, $psychologist->id, $start->copy()->addMinutes(70), (string) Str::uuid());
        $this->assertSame('pending_payment', $hold->status);
        $this->assertSame('confirmed', $existing->fresh()->status);
    }

    public function test_biography_is_published_only_after_review_of_current_revision(): void
    {
        $psychologist = $this->user('psychologist', 'psych@example.test');
        $admin = $this->user('admin', 'admin@example.test');
        $old = str_repeat('Old public text. ', 6);
        $candidate = trim(str_repeat('New proposed text. ', 6));
        $newer = trim(str_repeat('Second proposed text. ', 6));
        $profile = $psychologist->psychologistProfile()->create(['verification_status' => 'approved', 'session_price' => 1000, 'biography' => $old]);
        $this->actingAs($psychologist)->post(route('psychologist.profile-settings.biography'), ['biography' => $candidate])->assertRedirect();
        $this->assertSame($old, $profile->fresh()->biography);
        $this->get(route('psychologists.index'))->assertDontSee('New proposed text.');
        $this->post(route('psychologist.profile-settings.biography'), ['biography' => $newer])->assertRedirect();
        $url = route('admin.biography-reviews.review', $profile);
        $this->actingAs($admin)->get(route('admin.biography-reviews.index'))->assertOk()->assertSee('Second proposed text.');
        $this->patch($url, ['revision' => 1, 'decision' => 'approve'])->assertStatus(409);
        $this->assertSame($old, $profile->fresh()->biography);
        $this->patch($url, ['revision' => 2, 'decision' => 'approve'])->assertRedirect();
        $this->assertSame($newer, $profile->fresh()->biography);
        $this->assertSame('approved', $profile->fresh()->biography_review_status);
        $this->assertNull($profile->fresh()->pending_biography);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $psychologist->id, 'type' => 'profile_review_updated']);
        $this->get(route('psychologists.index'))->assertSee('Second proposed text.');
    }
}
