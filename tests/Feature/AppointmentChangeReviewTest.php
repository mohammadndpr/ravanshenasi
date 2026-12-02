<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentChangeRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentChangeReviewTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        return User::create(['name' => $email, 'email' => $email, 'password' => 'password123', 'role' => $role, 'is_active' => true]);
    }

    public function test_review_is_audited_scoped_and_never_changes_appointment_or_payment(): void
    {
        $psychologist = $this->user('psychologist', 'psych@example.test');
        $other = $this->user('psychologist', 'other@example.test');
        $client = $this->user('client', 'client@example.test');
        $admin = $this->user('admin', 'admin@example.test');
        $starts = now()->addDays(3)->startOfHour();
        $appointment = Appointment::create(['psychologist_id' => $psychologist->id, 'client_id' => $client->id, 'starts_at' => $starts, 'ends_at' => $starts->copy()->addHour(), 'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT']);
        $this->actingAs($psychologist)->post(route('appointments.change-requests.store', $appointment), ['type' => 'reschedule', 'reason' => 'schedule_change', 'explanation' => 'private explanation', 'proposed_starts_at' => $starts->copy()->addDay()->format('Y-m-d\TH:i')])->assertRedirect();
        $change = AppointmentChangeRequest::firstOrFail();
        $this->assertSame($starts->copy()->addDay()->format('Y-m-d H:i'), $change->proposed_starts_at->format('Y-m-d H:i'));
        $this->assertStringNotContainsString('private explanation', $change->getRawOriginal('explanation'));
        $url = route('admin.appointment-change-requests.update', $change);
        $this->actingAs($other)->get(route('admin.appointment-change-requests.index'))->assertForbidden();
        $this->patch($url, ['status' => 'under_review'])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.appointment-change-requests.index'))->assertOk()->assertSee('psych@example.test');
        $this->patch($url, ['status' => 'under_review'])->assertRedirect();
        $this->patch($url, ['status' => 'under_review'])->assertRedirect();
        $this->assertDatabaseCount('appointment_change_events', 2);
        $this->actingAs($psychologist)->post(route('appointments.change-requests.store', $appointment), ['type' => 'cancel', 'reason' => 'technical'])->assertSessionHasErrors('type');
        $this->actingAs($admin)->patch($url, ['status' => 'rejected'])->assertSessionHasErrors('review_note');
        $this->patch($url, ['status' => 'rejected', 'review_note' => 'دلیل رد'])->assertRedirect();
        $this->assertDatabaseCount('appointment_change_events', 3);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $psychologist->id, 'type' => 'appointment_change_updated']);
        $this->assertSame('confirmed', $appointment->fresh()->status);
        $this->assertSame($starts->format('Y-m-d H:i:s'), $appointment->fresh()->starts_at->format('Y-m-d H:i:s'));
        $this->actingAs($psychologist)->get(route('appointments.index'))->assertSee('ردشده')->assertSee('دلیل رد');
        $this->actingAs($other)->get(route('appointments.index'))->assertDontSee('دلیل رد');
        $this->actingAs($admin)->patch($url, ['status' => 'under_review'])->assertStatus(409);
    }
}
