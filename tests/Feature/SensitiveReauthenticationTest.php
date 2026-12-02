<?php

namespace Tests\Feature;

use App\Models\ClinicalCase;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SensitiveReauthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_clinical_access_requires_recent_password_and_expires(): void
    {
        $psychologist = User::create(['name' => 'Counselor', 'email' => 'psych@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $client = User::create(['name' => 'Client', 'email' => 'client@example.test', 'password' => 'password123', 'role' => 'client', 'is_active' => true]);
        $case = ClinicalCase::create(['client_id' => $client->id, 'psychologist_id' => $psychologist->id, 'status' => 'open']);
        $url = route('psychologist.cases.show', $case);
        $this->actingAs($psychologist)->withSession(['sensitive_reauth' => null])->get($url)->assertRedirect(route('psychologist.reauthenticate'));
        $this->get(route('psychologist.reauthenticate'))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->post(route('psychologist.reauthenticate.confirm'), ['password' => 'wrong'])->assertSessionHasErrors('password')->assertSessionMissing('_old_input.password');
        $this->post(route('psychologist.reauthenticate.confirm'), ['password' => 'password123'])->assertRedirect('/psychologist/cases/'.$case->id);
        $this->get($url)->assertOk();
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $psychologist->id, 'action' => 'sensitive_reauth.succeeded']);
        $this->travel(16)->minutes();
        $this->get($url)->assertRedirect(route('psychologist.reauthenticate'));
        $this->travelBack();
    }

    public function test_confirmation_attempts_are_rate_limited_per_account(): void
    {
        $psychologist = User::create(['name' => 'Counselor', 'email' => 'psych@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $this->actingAs($psychologist);
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('psychologist.reauthenticate.confirm'), ['password' => 'wrong'])->assertSessionHasErrors('password');
        }
        $this->post(route('psychologist.reauthenticate.confirm'), ['password' => 'password123'])->assertSessionHasErrors('password');
        $this->assertDatabaseCount('audit_logs', 5);
    }
    public function test_expired_confirmation_does_not_save_or_replay_note_and_password_change_revokes_it(): void
    {
        $psychologist = User::create(['name' => 'Counselor', 'email' => 'psych@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $client = User::create(['name' => 'Client', 'email' => 'client@example.test', 'password' => 'password123', 'role' => 'client', 'is_active' => true]);
        $case = ClinicalCase::create(['client_id' => $client->id, 'psychologist_id' => $psychologist->id, 'status' => 'open']);
        $appointment = Appointment::create(['psychologist_id' => $psychologist->id, 'client_id' => $client->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(), 'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT']);
        $this->actingAs($psychologist)->withSession(['sensitive_reauth' => null])->post(route('psychologist.cases.notes.store', $case), ['appointment_id' => $appointment->id, 'focus' => 'private text', 'action' => 'draft'])->assertRedirect(route('psychologist.reauthenticate'));
        $this->assertDatabaseCount('session_notes', 0);
        $this->post(route('psychologist.reauthenticate.confirm'), ['password' => 'password123'])->assertRedirect('/psychologist/clients');
        $this->assertDatabaseCount('session_notes', 0);
        $psychologist->update(['password' => 'changed-password']);
        $this->get(route('psychologist.cases.show', $case))->assertRedirect(route('psychologist.reauthenticate'));
    }

}
