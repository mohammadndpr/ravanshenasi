<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserNotification;
use App\Services\AppointmentBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class NotificationsAndBillingTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        return User::create(['name' => 'Private Name', 'email' => $email, 'password' => 'password123', 'role' => $role, 'is_active' => true]);
    }

    public function test_notifications_are_private_and_can_only_be_read_by_recipient(): void
    {
        $recipient = $this->user('client', 'client@example.test');
        $other = $this->user('client', 'other@example.test');
        $notification = UserNotification::create(['user_id' => $recipient->id, 'type' => 'referral_consent_requested']);
        $this->actingAs($other)->get(route('notifications.index'))->assertOk()->assertDontSee('درخواستی برای بررسی شما ثبت شده است');
        $this->post(route('notifications.read', $notification))->assertNotFound();
        $this->assertNull($notification->fresh()->read_at);
        $this->actingAs($recipient)->get(route('notifications.index'))->assertOk()->assertSee('درخواستی برای بررسی شما ثبت شده است')->assertDontSee('Private Name');
        $this->post(route('notifications.read', $notification))->assertRedirect();
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_booking_fails_closed_before_transferring_money_or_creating_appointment(): void
    {
        $psychologist = $this->user('psychologist', 'psychologist@example.test');
        $client = $this->user('client', 'client@example.test');
        $start = now()->addDays(2)->startOfDay()->addHours(10);
        $psychologist->psychologistProfile()->create(['verification_status' => 'approved', 'session_price' => 1000, 'session_duration_minutes' => 50]);
        $psychologist->availabilities()->create(['weekday' => $start->dayOfWeek, 'starts_at' => '09:00', 'ends_at' => '12:00', 'is_active' => true]);
        try {
            app(AppointmentBookingService::class)->book($client, $psychologist->id, $start);
            $this->fail('The unconfigured financial flow must not book.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('مالی', $exception->errors()['starts_at'][0]);
        }
        $this->assertDatabaseCount('appointments', 0);
    }
}
