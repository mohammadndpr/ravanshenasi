<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use App\Services\AppointmentBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReleaseAppointmentHoldTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        return User::create(['name' => 'Test', 'email' => $email, 'password' => 'password123', 'role' => $role, 'is_active' => true]);
    }

    public function test_owner_can_release_unpaid_hold_once_and_slot_is_immediately_available(): void
    {
        $psychologist = $this->user('psychologist', 'psych@example.test');
        $client = $this->user('client', 'client@example.test');
        $other = $this->user('client', 'other@example.test');
        $psychologist->psychologistProfile()->create(['verification_status' => 'approved', 'session_price' => 1000, 'session_duration_minutes' => 50]);
        $start = now()->addDays(2)->startOfDay()->addHours(10);
        $psychologist->availabilities()->create(['weekday' => $start->dayOfWeek, 'starts_at' => '09:00', 'ends_at' => '12:00', 'is_active' => true]);
        $booking = app(AppointmentBookingService::class);
        $hold = $booking->hold($client, $psychologist->id, $start, (string) Str::uuid());
        $url = route('appointments.hold.release', $hold);
        $this->actingAs($other)->post($url)->assertNotFound();
        $this->actingAs($psychologist)->post($url)->assertForbidden();
        $this->actingAs($client)->get(route('appointments.index'))->assertSee('آزادکردن رزرو موقت');
        $this->post($url)->assertRedirect();
        $this->post($url)->assertRedirect();
        $this->assertSame('cancelled', $hold->fresh()->status);
        $this->assertSame(1, \Illuminate\Support\Facades\DB::table('appointment_events')->where('appointment_id', $hold->id)->where('action', 'hold_released')->count());
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $client->id, 'action' => 'appointment.hold_released']);
        $this->get(route('appointments.show', $hold))->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertSee('رزرو موقت ثبت شد')->assertSee('رزرو موقت آزاد شد');
        $this->actingAs($other)->get(route('appointments.show', $hold))->assertNotFound();
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transfers', 0);
        $replacement = $booking->hold($other, $psychologist->id, $start, (string) Str::uuid());
        $this->assertSame('pending_payment', $replacement->status);
    }

    public function test_confirmed_and_legacy_pending_appointments_cannot_be_released_as_holds(): void
    {
        $psychologist = $this->user('psychologist', 'psych@example.test');
        $client = $this->user('client', 'client@example.test');
        $base = ['psychologist_id' => $psychologist->id, 'client_id' => $client->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(), 'price' => 1000, 'currency' => 'IRT'];
        $confirmed = Appointment::create($base + ['status' => 'confirmed', 'booking_key' => (string) Str::uuid(), 'hold_expires_at' => now()->addMinutes(10)]);
        $legacy = Appointment::create($base + ['status' => 'pending_payment']);
        $this->actingAs($client)->post(route('appointments.hold.release', $confirmed))->assertStatus(409);
        $this->post(route('appointments.hold.release', $legacy))->assertStatus(409);
        $this->assertSame('confirmed', $confirmed->fresh()->status);
        $this->assertSame('pending_payment', $legacy->fresh()->status);
        $this->assertDatabaseCount('appointment_events', 0);
    }
}
