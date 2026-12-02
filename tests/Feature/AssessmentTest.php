<?php

namespace Tests\Feature;

use App\Models\AssessmentAssignment;
use App\Models\AssessmentTemplate;
use App\Models\ClinicalCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        return User::create(['name' => $email, 'email' => $email, 'password' => 'password123', 'role' => $role, 'is_active' => true]);
    }

    public function test_case_withdrawal_cancels_pending_forms_but_retains_submitted_responses(): void
    {
        $admin = $this->user('admin', 'assessment-admin@example.test');
        $counselor = $this->user('psychologist', 'assessment-counselor@example.test');
        $client = $this->user('client', 'assessment-client@example.test');
        $case = ClinicalCase::create(['client_id' => $client->id, 'psychologist_id' => $counselor->id, 'status' => 'open']);
        $this->actingAs($admin)->post(route('admin.assessments.templates.store'), ['title' => 'Form', 'purpose' => 'Care', 'questions' => 'Q1'])->assertRedirect();
        $template = AssessmentTemplate::firstOrFail();
        $this->post(route('admin.assessments.assign'), ['clinical_case_id' => $case->id, 'assessment_template_id' => $template->id])->assertRedirect();
        $submitted = AssessmentAssignment::firstOrFail();
        $this->actingAs($client)->post(route('client.assessments.respond', $submitted), ['decision' => 'submit', 'consent' => '1', 'responses' => ['private answer']])->assertRedirect();
        $this->actingAs($admin)->post(route('admin.assessments.assign'), ['clinical_case_id' => $case->id, 'assessment_template_id' => $template->id])->assertRedirect();
        $pending = AssessmentAssignment::orderByDesc('id')->firstOrFail();
        $this->actingAs($client)->post(route('client.clinical-consents.respond', $case), ['decision' => 'withdraw'])->assertRedirect();
        $this->assertSame('case_closed', $pending->fresh()->status);
        $this->assertSame('submitted', $submitted->fresh()->status);
        $this->assertSame(['private answer'], $submitted->fresh()->responses);
        $this->post(route('client.assessments.respond', $pending), ['decision' => 'submit', 'consent' => '1', 'responses' => ['answer']])->assertStatus(409);
        $this->actingAs($counselor)->get(route('psychologist.assessments.show', $submitted))->assertForbidden();
        $this->actingAs($client)->post(route('client.assessments.respond', $submitted), ['decision' => 'withdraw'])->assertRedirect();
        $this->assertSame('withdrawn', $submitted->fresh()->status);
    }

    public function test_assessment_requires_consent_and_access_is_scoped_and_revocable(): void
    {
        $admin = $this->user('admin', 'admin@example.test');
        $counselor = $this->user('psychologist', 'one@example.test');
        $other = $this->user('psychologist', 'two@example.test');
        $client = $this->user('client', 'client@example.test');
        $stranger = $this->user('client', 'stranger@example.test');
        $case = ClinicalCase::create(['client_id' => $client->id, 'psychologist_id' => $counselor->id, 'status' => 'open']);
        $this->actingAs($other)->post(route('admin.assessments.templates.store'), ['title'=>'Form', 'purpose'=>'Care', 'questions'=>"Q1\nQ2"])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.assessments.templates.store'), ['title'=>'Form', 'purpose'=>'Care', 'questions'=>"Q1\nQ2"])->assertRedirect();
        $template = AssessmentTemplate::firstOrFail();
        $this->post(route('admin.assessments.assign'), ['clinical_case_id' => $case->id, 'assessment_template_id' => $template->id])->assertRedirect();
        $assessment = AssessmentAssignment::firstOrFail();
        $this->assertDatabaseHas('user_notifications', ['user_id' => $client->id, 'type' => 'assessment_requested']);
        $this->actingAs($stranger)->post(route('client.assessments.respond', $assessment), ['decision' => 'decline'])->assertNotFound();
        $this->actingAs($counselor)->get(route('psychologist.assessments.show', $assessment))->assertNotFound();
        $this->actingAs($client)->get(route('client.assessments.index'))->assertOk()->assertSee('one@example.test')->assertSee('Q1');
        $payload = ['decision'=>'submit', 'responses'=>['secret answer', 'another answer']];
        $this->post(route('client.assessments.respond', $assessment), $payload)->assertSessionHasErrors('consent')->assertSessionMissing('_old_input.responses');
        $this->assertNull($assessment->fresh()->responses);
        $this->post(route('client.assessments.respond', $assessment), $payload + ['consent'=>'1'])->assertRedirect();
        $this->assertStringNotContainsString('secret answer', $assessment->fresh()->getRawOriginal('responses'));
        $this->assertNotNull($assessment->fresh()->consented_at);
        $this->actingAs($other)->get(route('psychologist.assessments.show', $assessment))->assertForbidden();
        $this->actingAs($admin)->get(route('psychologist.assessments.show', $assessment))->assertForbidden();
        $this->actingAs($counselor)->get(route('psychologist.assessments.show', $assessment))->assertOk()->assertSee('secret answer');
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $counselor->id, 'action' => 'assessment.response_viewed', 'resource_id' => $assessment->id]);
        $this->actingAs($client)->post(route('client.assessments.respond', $assessment), ['decision'=>'withdraw'])->assertRedirect();
        $this->actingAs($counselor)->get(route('psychologist.assessments.show', $assessment))->assertNotFound();
        $this->assertSame('withdrawn', $assessment->fresh()->status);
    }
}
