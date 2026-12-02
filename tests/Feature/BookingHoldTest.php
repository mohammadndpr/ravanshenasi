<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use App\Services\AppointmentBookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingHoldTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        return User::create(['name' => 'Test', 'email' => $email, 'password' => 'password123', 'role' => $role, 'is_active' => true]);
    }

    public function test_hold_is_idempotent_locks_slot_and_expires_without_money_movement(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-01 09:00:00', config('app.timezone')));
        $psychologist = $this->user('psychologist', 'psych@example.test');
        $first = $this->user('client', 'first@example.test');
        $second = $this->user('client', 'second@example.test');
        $psychologist->psychologistProfile()->create(['verification_status' => 'approved', 'session_price' => 1000, 'session_duration_minutes' => 50]);
        $start = now()->addDay()->startOfDay()->addHours(10);
        $psychologist->availabilities()->create(['weekday' => $start->dayOfWeek, 'starts_at' => '09:00', 'ends_at' => '12:00', 'is_active' => true]);
        $key = (string) Str::uuid();
        $service = app(AppointmentBookingService::class);
        $hold = $service->hold($first, $psychologist->id, $start, $key);
        $this->assertSame('pending_payment', $hold->status);
        $this->assertSame(1000, (int) $hold->price);
        $this->assertSame($hold->id, $service->hold($first, $psychologist->id, $start, $key)->id);
        $this->assertDatabaseCount('appointments', 1);
        try {
            $service->hold($second, $psychologist->id, $start, (string) Str::uuid());
            $this->fail('A live hold must prevent another hold on the same slot.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('starts_at', $exception->errors());
        }
        $this->assertDatabaseCount('appointment_events', 1);
        Carbon::setTestNow(now()->addMinutes(11));
        $this->artisan('appointments:expire-holds')->assertSuccessful();
        $this->artisan('appointments:expire-holds')->assertSuccessful();
        $this->assertSame('expired', $hold->fresh()->status);
        $this->assertDatabaseCount('appointment_events', 2);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $first->id, 'type' => 'hold_expired']);
        $newHold = $service->hold($second, $psychologist->id, $start, (string) Str::uuid());
        $this->assertSame('pending_payment', $newHold->status);
        $this->assertNull($newHold->jitsi_room);
        Carbon::setTestNow();
    }

    public function test_client_cannot_reuse_key_for_other_time_or_hold_multiple_slots(): void
    {
        $psychologist = $this->user('psychologist', 'psych@example.test');
        $client = $this->user('client', 'client@example.test');
        $psychologist->psychologistProfile()->create(['verification_status' => 'approved', 'session_price' => 1000, 'session_duration_minutes' => 50]);
        $start = now()->addDays(2)->startOfDay()->addHours(10);
        $psychologist->availabilities()->create(['weekday' => $start->dayOfWeek, 'starts_at' => '09:00', 'ends_at' => '13:00', 'is_active' => true]);
        $key = (string) Str::uuid();
        $service = app(AppointmentBookingService::class);
        $service->hold($client, $psychologist->id, $start, $key);
        foreach ([$key, (string) Str::uuid()] as $reusedKey) {
            try {
                $service->hold($client, $psychologist->id, $start->copy()->addHours(2), $reusedKey);
                $this->fail('Key reuse or multiple simultaneous holds should be rejected.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
        $this->assertDatabaseCount('appointments', 1);
    }
    public function test_client_can_submit_hold_without_implicit_payment(): void
    {
        $psychologist = $this->user('psychologist', 'psych@example.test');
        $client = $this->user('client', 'client@example.test');
        $psychologist->psychologistProfile()->create(['verification_status' => 'approved', 'session_price' => 1000, 'session_duration_minutes' => 50]);
        $start = now()->addDays(2)->startOfDay()->addHours(10);
        $psychologist->availabilities()->create(['weekday' => $start->dayOfWeek, 'starts_at' => '09:00', 'ends_at' => '12:00', 'is_active' => true]);
        $key = (string) Str::uuid();
        $this->actingAs($client)->get(route('appointments.create', $psychologist))->assertOk()->assertSee('پرداخت و رزرو قطعی هنوز در دسترس نیست');
        $this->post(route('appointments.store', $psychologist), ['starts_at' => $start->format('Y-m-d\TH:i'), 'booking_key' => $key])->assertRedirect('/appointments');
        $this->assertDatabaseHas('appointments', ['client_id' => $client->id, 'status' => 'pending_payment', 'booking_key' => $key]);
        $this->get(route('appointments.index'))->assertOk()->assertSee('پرداخت هنوز در دسترس نیست');
    }

}
