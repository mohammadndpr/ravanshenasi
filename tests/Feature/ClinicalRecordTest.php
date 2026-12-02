<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\ClinicalCase;
use App\Models\SessionNote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicalRecordTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        return User::create(['name' => 'Test', 'email' => $email, 'password' => 'password123', 'role' => $role, 'is_active' => true]);
    }

    public function test_explicit_assignment_and_versioned_encrypted_notes(): void
    {
        $psychologist = $this->user('psychologist', 'one@example.test');
        $other = $this->user('psychologist', 'two@example.test');
        $client = $this->user('client', 'client@example.test');
        $admin = $this->user('admin', 'admin@example.test');
        $appointment = Appointment::create(['psychologist_id' => $psychologist->id, 'client_id' => $client->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(), 'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT']);
        $url = route('admin.clinical-assignments.store', $appointment);
        $this->actingAs($other)->post($url)->assertForbidden();
        $this->actingAs($admin)->post($url)->assertRedirect();
        $case = ClinicalCase::firstOrFail();
        $this->actingAs($other)->get(route('psychologist.cases.show', $case))->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $other->id, 'action' => 'clinical_case.view_denied', 'resource_type' => 'clinical_case', 'resource_id' => $case->id]);
        $this->actingAs($client)->get(route('psychologist.cases.show', $case))->assertForbidden();
        $this->actingAs($admin)->get(route('psychologist.cases.show', $case))->assertForbidden();
        $this->actingAs($psychologist)->get(route('psychologist.cases.show', $case))->assertForbidden();
        $this->post(route('psychologist.cases.notes.store', $case), ['focus' => 'must not be logged', 'action' => 'finalize'])->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $psychologist->id, 'action' => 'clinical_case.update_denied', 'resource_id' => $case->id]);
        $this->assertStringNotContainsString('must not be logged', json_encode(\Illuminate\Support\Facades\DB::table('audit_logs')->get(), JSON_UNESCAPED_UNICODE));
        $this->actingAs($client)->post(route('client.clinical-consents.respond', $case), ['decision' => 'accept', 'consent' => '1', 'version' => '1'])->assertSessionHasErrors('version');
        $this->assertSame('awaiting_consent', $case->fresh()->status);
        $this->post(route('client.clinical-consents.respond', $case), ['decision' => 'accept', 'consent' => '1', 'version' => '2'])->assertRedirect();
        $this->actingAs($psychologist)->get(route('psychologist.cases.show', $case))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $noteUrl = route('psychologist.cases.notes.store', $case);
        $this->post($noteUrl, ['appointment_id' => $appointment->id, 'focus' => 'secret first', 'action' => 'finalize'])->assertRedirect();
        $this->assertDatabaseCount('session_notes', 1);
        $first = SessionNote::firstOrFail();
        $this->assertSame('secret first', $first->content['focus']);
        $this->assertStringNotContainsString('secret first', $first->getRawOriginal('content'));
        $this->post($noteUrl, ['appointment_id' => $appointment->id, 'focus' => 'secret second', 'action' => 'finalize'])->assertSessionHasErrors('correction_reason')->assertSessionMissing('_old_input.focus');
        $this->assertDatabaseCount('session_notes', 1);
        $this->post($noteUrl, ['appointment_id' => $appointment->id, 'focus' => 'secret second', 'action' => 'finalize', 'correction_reason' => 'correction'])->assertRedirect();
        $this->assertDatabaseCount('session_notes', 2);
        $this->assertSame('secret first', $first->fresh()->content['focus']);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $psychologist->id, 'action' => 'session_note.finalized']);
        $this->actingAs($psychologist)->get(route('psychologist.cases.show', $case))->assertOk();
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $psychologist->id, 'action' => 'session_note.viewed', 'resource_id' => $first->id]);
        $this->actingAs($client)->post(route('client.clinical-consents.respond', $case), ['decision' => 'withdraw'])->assertRedirect();
        $this->assertDatabaseCount('session_notes', 2);
        $this->assertDatabaseHas('clinical_consent_events', ['clinical_case_id' => $case->id, 'decision' => 'withdraw', 'version' => '2']);
        $this->actingAs($psychologist)->get(route('psychologist.cases.show', $case))->assertForbidden();
        $this->actingAs($admin)->post($url)->assertRedirect();
        $this->assertSame('awaiting_consent', $case->fresh()->status);
        $this->actingAs($client)->post(route('client.clinical-consents.respond', $case), ['decision' => 'accept'])->assertSessionHasErrors('consent');
        $this->post(route('client.clinical-consents.respond', $case), ['decision' => 'accept', 'consent' => '1', 'version' => '2'])->assertRedirect();
        $this->assertSame('open', $case->fresh()->status);
        $this->assertDatabaseCount('clinical_consent_events', 3);
        $history = route('client.clinical-consents.history', $case);
        $this->get($history)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertSee('پس‌گرفتن رضایت')->assertSee('موافقت');
        $this->actingAs($other)->get($history)->assertForbidden();
        $stranger = $this->user('client', 'history-stranger@example.test');
        $this->actingAs($stranger)->get($history)->assertNotFound();
    }

    public function test_admin_closure_requires_new_client_consent_to_reopen(): void
    {
        $psychologist = $this->user('psychologist', 'close-psych@example.test');
        $client = $this->user('client', 'close-client@example.test');
        $admin = $this->user('admin', 'close-admin@example.test');
        $appointment = $this->appointmentForClosure($psychologist, $client);
        $case = ClinicalCase::create(['client_id' => $client->id, 'psychologist_id' => $psychologist->id, 'status' => 'open']);
        $close = route('admin.clinical-assignments.close', $case);
        $this->actingAs($psychologist)->post($close, ['reason' => 'completed'])->assertForbidden();
        $this->actingAs($admin)->post($close, ['reason' => 'invalid'])->assertSessionHasErrors('reason');
        $this->post($close, ['reason' => 'client_request'])->assertRedirect();
        $this->assertSame('closed', $case->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'action' => 'clinical_case.closed_client_request']);
        $this->actingAs($psychologist)->get(route('psychologist.cases.show', $case))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.clinical-assignments.store', $appointment))->assertRedirect();
        $this->assertSame('awaiting_consent', $case->fresh()->status);
        $this->actingAs($psychologist)->get(route('psychologist.cases.show', $case))->assertForbidden();
        $this->actingAs($client)->post(route('client.clinical-consents.respond', $case), ['decision' => 'accept', 'consent' => '1', 'version' => '2'])->assertRedirect();
        $this->actingAs($psychologist)->get(route('psychologist.cases.show', $case))->assertOk();
    }

    private function appointmentForClosure(User $psychologist, User $client): Appointment
    {
        return Appointment::create(['psychologist_id' => $psychologist->id, 'client_id' => $client->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(), 'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT']);
    }

    public function test_case_and_assessment_lists_are_closed_when_clinical_access_is_disabled(): void
    {
        $psychologist = $this->user('psychologist', 'psychologist@example.test');
        $client = $this->user('client', 'client@example.test');
        ClinicalCase::create(['client_id' => $client->id, 'psychologist_id' => $psychologist->id, 'status' => 'open']);

        $this->actingAs($psychologist)->get(route('psychologist.clients.index'))->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
        config(['app.clinical_case_access_enabled' => false]);
        $this->get(route('psychologist.clients.index'))->assertStatus(423);
        $this->get(route('psychologist.assessments.index'))->assertStatus(423);
    }

    public function test_other_counselors_appointment_cannot_be_used_in_case(): void
    {
        $psychologist = $this->user('psychologist', 'one@example.test');
        $other = $this->user('psychologist', 'two@example.test');
        $client = $this->user('client', 'client@example.test');
        $case = ClinicalCase::create(['client_id' => $client->id, 'psychologist_id' => $psychologist->id, 'status' => 'open']);
        $appointment = Appointment::create(['psychologist_id' => $other->id, 'client_id' => $client->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(), 'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT']);
        $this->actingAs($psychologist)->post(route('psychologist.cases.notes.store', $case), ['appointment_id' => $appointment->id, 'focus' => 'test', 'action' => 'draft'])->assertNotFound();
        $this->assertDatabaseCount('session_notes', 0);
    }
}
