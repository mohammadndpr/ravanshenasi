<?php

namespace Tests\Feature;

use App\Models\ClinicalCase;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferralTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        $user = User::create(['name' => $email, 'email' => $email, 'password' => 'password123', 'role' => $role, 'is_active' => true]);
        if ($role === 'psychologist') {
            $user->psychologistProfile()->create(['verification_status' => 'approved']);
        }
        return $user;
    }

    public function test_referral_requires_client_consent_and_target_acceptance(): void
    {
        $source = $this->user('psychologist', 'source@example.test');
        $target = $this->user('psychologist', 'target@example.test');
        $other = $this->user('psychologist', 'other@example.test');
        $client = $this->user('client', 'client@example.test');
        $case = ClinicalCase::create(['client_id' => $client->id, 'psychologist_id' => $source->id, 'status' => 'open']);
        $payload = ['target_id' => $target->id, 'reason' => 'specialty', 'note' => 'confidential referral'];
        $this->actingAs($other)->post(route('psychologist.referrals.store', $case), $payload)->assertForbidden();
        $this->actingAs($source)->post(route('psychologist.referrals.store', $case), $payload)->assertRedirect();
        $referral = Referral::firstOrFail();
        $this->assertDatabaseHas('user_notifications', ['user_id' => $client->id, 'type' => 'referral_consent_requested']);
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $target->id, 'type' => 'referral_received']);
        $this->assertStringNotContainsString('confidential referral', $referral->getRawOriginal('note'));
        $this->actingAs($target)->get(route('psychologist.referrals.index'))->assertOk()->assertDontSee('confidential referral');
        $this->post(route('psychologist.referrals.respond', $referral), ['decision' => 'accept'])->assertStatus(409);
        $this->assertDatabaseMissing('clinical_cases', ['client_id' => $client->id, 'psychologist_id' => $target->id]);
        $this->actingAs($client)->get(route('client.referrals.index'))->assertOk()->assertSee('confidential referral');
        $this->post(route('client.referrals.consent', $referral), ['decision' => 'accept'])->assertRedirect();
        $this->assertNotNull($referral->fresh()->consented_at);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $target->id, 'type' => 'referral_received']);
        $this->actingAs($target)->get(route('psychologist.referrals.index'))->assertOk()->assertSee('confidential referral');
        $this->actingAs($other)->post(route('psychologist.referrals.respond', $referral), ['decision' => 'accept'])->assertNotFound();
        $this->actingAs($target)->post(route('psychologist.referrals.respond', $referral), ['decision' => 'accept'])->assertRedirect();
        $this->assertDatabaseHas('clinical_cases', ['client_id' => $client->id, 'psychologist_id' => $target->id, 'status' => 'awaiting_consent']);
        $this->actingAs($target)->get(route('psychologist.cases.show', $case))->assertForbidden();
        $this->post(route('psychologist.referrals.respond', $referral), ['decision' => 'accept'])->assertStatus(409);
    }

    public function test_withdrawal_after_acceptance_closes_only_referral_managed_case(): void
    {
        $source = $this->user('psychologist', 'src@example.test');
        $target = $this->user('psychologist', 'dest@example.test');
        $client = $this->user('client', 'person@example.test');
        $other = $this->user('client', 'other-person@example.test');
        $case = ClinicalCase::create(['client_id' => $client->id, 'psychologist_id' => $source->id, 'status' => 'open']);
        $this->actingAs($source)->post(route('psychologist.referrals.store', $case), ['target_id' => $target->id, 'reason' => 'other'])->assertRedirect();
        $referral = Referral::firstOrFail();
        $this->actingAs($client)->post(route('client.referrals.consent', $referral), ['decision' => 'accept'])->assertRedirect();
        $this->actingAs($target)->post(route('psychologist.referrals.respond', $referral), ['decision' => 'accept'])->assertRedirect();
        $targetCase = ClinicalCase::where('client_id', $client->id)->where('psychologist_id', $target->id)->firstOrFail();
        $this->get(route('psychologist.cases.show', $targetCase))->assertForbidden();
        $this->actingAs($client)->post(route('client.clinical-consents.respond', $targetCase), ['decision' => 'accept', 'consent' => '1', 'version' => '2'])->assertRedirect();
        $this->actingAs($target)->get(route('psychologist.cases.show', $targetCase))->assertOk();
        $this->actingAs($other)->post(route('client.referrals.consent', $referral), ['decision' => 'withdraw'])->assertNotFound();
        $this->actingAs($client)->get(route('client.referrals.index'))->assertSee('ارجاع پذیرفته شده است');
        $this->post(route('client.referrals.consent', $referral), ['decision' => 'withdraw'])->assertRedirect();
        $this->assertSame('consent_withdrawn', $targetCase->fresh()->status);
        $this->assertNotNull($referral->fresh()->withdrawn_at);
        $this->actingAs($target)->get(route('psychologist.cases.show', $targetCase))->assertForbidden();
        $this->assertSame('open', $case->fresh()->status);
    }

    public function test_withdrawing_referral_does_not_close_a_preexisting_case(): void
    {
        $source = $this->user('psychologist', 's2@example.test');
        $target = $this->user('psychologist', 't2@example.test');
        $client = $this->user('client', 'c2@example.test');
        $case = ClinicalCase::create(['client_id' => $client->id, 'psychologist_id' => $source->id, 'status' => 'open']);
        $existing = ClinicalCase::create(['client_id' => $client->id, 'psychologist_id' => $target->id, 'status' => 'open']);
        $this->actingAs($source)->post(route('psychologist.referrals.store', $case), ['target_id' => $target->id, 'reason' => 'other'])->assertRedirect();
        $referral = Referral::firstOrFail();
        $this->actingAs($client)->post(route('client.referrals.consent', $referral), ['decision' => 'accept'])->assertRedirect();
        $this->actingAs($target)->post(route('psychologist.referrals.respond', $referral), ['decision' => 'accept'])->assertRedirect();
        $this->actingAs($client)->post(route('client.referrals.consent', $referral), ['decision' => 'withdraw'])->assertRedirect();
        $this->assertSame('open', $existing->fresh()->status);
    }

    public function test_withdrawing_case_consent_cancels_pending_referrals(): void
    {
        $source = $this->user('psychologist', 'closed-source@example.test');
        $target = $this->user('psychologist', 'closed-target@example.test');
        $client = $this->user('client', 'closed-client@example.test');
        $case = ClinicalCase::create(['client_id' => $client->id, 'psychologist_id' => $source->id, 'status' => 'open']);
        $this->actingAs($source)->post(route('psychologist.referrals.store', $case), ['target_id' => $target->id, 'reason' => 'other', 'note' => 'private referral text'])->assertRedirect();
        $referral = Referral::firstOrFail();
        $this->actingAs($client)->post(route('client.referrals.consent', $referral), ['decision' => 'accept'])->assertRedirect();
        $this->actingAs($target)->get(route('psychologist.referrals.index'))->assertSee('private referral text');
        $this->actingAs($client)->post(route('client.clinical-consents.respond', $case), ['decision' => 'withdraw'])->assertRedirect();
        $this->assertSame('source_closed', $referral->fresh()->status);
        $this->actingAs($target)->get(route('psychologist.referrals.index'))->assertDontSee('private referral text');
        $this->post(route('psychologist.referrals.respond', $referral), ['decision' => 'accept'])->assertStatus(409);
    }

    public function test_withdrawn_consent_prevents_acceptance(): void
    {
        $source = $this->user('psychologist', 'source@example.test');
        $target = $this->user('psychologist', 'target@example.test');
        $client = $this->user('client', 'client@example.test');
        $case = ClinicalCase::create(['client_id' => $client->id, 'psychologist_id' => $source->id, 'status' => 'open']);
        $this->actingAs($source)->post(route('psychologist.referrals.store', $case), ['target_id' => $target->id, 'reason' => 'other'])->assertRedirect();
        $referral = Referral::firstOrFail();
        $this->actingAs($client)->post(route('client.referrals.consent', $referral), ['decision' => 'accept'])->assertRedirect();
        $this->post(route('client.referrals.consent', $referral), ['decision' => 'withdraw'])->assertRedirect();
        $this->actingAs($target)->post(route('psychologist.referrals.respond', $referral), ['decision' => 'accept'])->assertStatus(409);
        $this->assertDatabaseMissing('clinical_cases', ['client_id' => $client->id, 'psychologist_id' => $target->id]);
    }
}
