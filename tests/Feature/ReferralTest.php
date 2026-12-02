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
        $this->assertDatabaseHas('clinical_cases', ['client_id' => $client->id, 'psychologist_id' => $target->id, 'status' => 'open']);
        $this->actingAs($target)->get(route('psychologist.cases.show', $case))->assertForbidden();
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
