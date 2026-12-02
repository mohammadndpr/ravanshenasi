<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeetingTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        return User::create(['name' => 'Private Name', 'email' => $email, 'password' => 'password123', 'role' => $role, 'is_active' => true]);
    }

    public function test_both_consents_and_secure_configuration_are_required_for_short_lived_token(): void
    {
        $psychologist = $this->user('psychologist', 'psych@example.test');
        $client = $this->user('client', 'client@example.test');
        $other = $this->user('client', 'other@example.test');
        $appointment = Appointment::create(['psychologist_id' => $psychologist->id, 'client_id' => $client->id, 'starts_at' => now()->subMinutes(5), 'ends_at' => now()->addMinutes(45), 'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT', 'jitsi_room' => 'room-ae454d6d-2b29-4bfc-b404-ccfc602caf12']);
        $join = route('appointments.meeting.join', $appointment);
        $consent = route('appointments.meeting.consent', $appointment);
        $this->actingAs($other)->get(route('appointments.meeting', $appointment))->assertForbidden();
        $this->actingAs($client)->post($join)->assertForbidden();
        $this->post($consent, ['decision' => 'accept'])->assertRedirect();
        $this->post($consent, ['decision' => 'accept'])->assertRedirect();
        $this->assertDatabaseCount('meeting_consents', 1);
        $this->actingAs($psychologist)->post($join)->assertForbidden();
        $this->post($consent, ['decision' => 'accept'])->assertRedirect();
        $this->post($join)->assertStatus(503);
        config(['jitsi.trusted_deployment' => true, 'jitsi.domain' => 'jitsi.example.test', 'jitsi.app_id' => 'app', 'jitsi.app_secret' => 'test-secret-with-32-bytes-minimum-length']);
        $response = $this->post($join)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        preg_match('/jwt=([^"\s]+)/', $response->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $claims = JWT::decode(urldecode($matches[1]), new Key('test-secret-with-32-bytes-minimum-length', 'HS256'));
        $this->assertSame($appointment->jitsi_room, $claims->room);
        $this->assertLessThanOrEqual(time() + 300, $claims->exp);
        $this->assertTrue($claims->context->user->moderator);
        $this->assertObjectNotHasProperty('email', $claims->context->user);
        $this->assertNotSame('Private Name', $claims->context->user->name);
        $this->actingAs($client)->post($consent, ['decision' => 'withdraw'])->assertRedirect();
        $this->actingAs($psychologist)->post($join)->assertForbidden();
    }

    public function test_only_assigned_counselor_can_report_a_technical_issue_after_start(): void
    {
        $psychologist = $this->user('psychologist', 'psych@example.test');
        $client = $this->user('client', 'client@example.test');
        $appointment = Appointment::create(['psychologist_id' => $psychologist->id, 'client_id' => $client->id, 'starts_at' => now()->subMinute(), 'ends_at' => now()->addMinutes(49), 'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT']);
        $url = route('appointments.meeting.report', $appointment);
        $this->actingAs($client)->post($url, ['session_status' => 'technical_issue'])->assertForbidden();
        $this->actingAs($psychologist)->post($url, ['session_status' => 'technical_issue'])->assertRedirect();
        $this->post($url, ['session_status' => 'technical_issue'])->assertRedirect();
        $this->assertSame('confirmed', $appointment->fresh()->status);
        $this->assertSame('technical_issue', $appointment->fresh()->session_status);
        $this->assertDatabaseCount('meeting_events', 1);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $client->id, 'type' => 'meeting_updated']);
    }
}
