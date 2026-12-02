<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\NotificationPreference;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentReminderTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        return User::create(['name' => 'Private Name', 'email' => $email, 'password' => 'password123', 'role' => $role, 'is_active' => true]);
    }

    public function test_reminders_are_unique_and_wait_until_quiet_hours_end(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-01 23:50:00', config('app.timezone')));
        $psychologist = $this->user('psychologist', 'psych@example.test');
        $client = $this->user('client', 'client@example.test');
        $start = now()->addMinutes(55);
        $appointment = Appointment::create(['psychologist_id' => $psychologist->id, 'client_id' => $client->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHour(), 'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT']);
        NotificationPreference::create(['user_id' => $psychologist->id, 'reminders_enabled' => true, 'quiet_start' => '23:00', 'quiet_end' => '00:30']);
        $this->artisan('appointments:send-reminders')->assertSuccessful();
        $this->artisan('appointments:send-reminders')->assertSuccessful();
        $this->assertDatabaseHas('user_notifications', ['user_id' => $client->id, 'type' => 'appointment_reminder']);
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $psychologist->id, 'type' => 'appointment_reminder']);
        $this->assertDatabaseCount('user_notifications', 1);
        Carbon::setTestNow(Carbon::parse('2026-03-02 00:30:00', config('app.timezone')));
        $this->artisan('appointments:send-reminders')->assertSuccessful();
        $this->assertDatabaseHas('user_notifications', ['user_id' => $psychologist->id, 'type' => 'appointment_reminder']);
        $this->assertDatabaseCount('user_notifications', 2);
        $this->actingAs($client)->get(route('notifications.index'))->assertSee('زمان نوبت شما نزدیک است')->assertDontSee('Private Name');
        $this->assertSame('confirmed', $appointment->fresh()->status);
        Carbon::setTestNow();
    }

    public function test_users_can_disable_reminders_and_only_edit_their_own_preferences(): void
    {
        $client = $this->user('client', 'client@example.test');
        $other = $this->user('client', 'other@example.test');
        $this->actingAs($client)->post(route('notifications.preferences.update'), ['user_id' => $other->id, 'quiet_start' => '12:00', 'quiet_end' => '12:00'])->assertSessionHasErrors('quiet_end');
        $this->post(route('notifications.preferences.update'), ['user_id' => $other->id, 'quiet_start' => '21:00', 'quiet_end' => '07:00'])->assertRedirect();
        $this->assertDatabaseHas('notification_preferences', ['user_id' => $client->id, 'reminders_enabled' => false, 'quiet_start' => '21:00']);
        $this->assertDatabaseMissing('notification_preferences', ['user_id' => $other->id]);
        $psychologist = $this->user('psychologist', 'psych@example.test');
        $start = now()->addMinutes(30);
        Appointment::create(['psychologist_id' => $psychologist->id, 'client_id' => $client->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHour(), 'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT']);
        $this->artisan('appointments:send-reminders')->assertSuccessful();
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $client->id, 'type' => 'appointment_reminder']);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $psychologist->id, 'type' => 'appointment_reminder']);
    }
}
