<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AvailabilityException;
use App\Models\User;
use App\Services\AppointmentBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SchedulingTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        return User::create(['name' => 'Test', 'email' => $email, 'password' => 'password123', 'role' => $role, 'is_active' => true]);
    }

    private function appointment(User $psychologist, User $client, Carbon $start): Appointment
    {
        return Appointment::create(['psychologist_id' => $psychologist->id, 'client_id' => $client->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHour(), 'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT']);
    }

    public function test_change_request_is_scoped_to_own_appointment_and_does_not_cancel_it(): void
    {
        $psychologist = $this->user('psychologist', 'one@example.test');
        $other = $this->user('psychologist', 'two@example.test');
        $client = $this->user('client', 'client@example.test');
        $appointment = $this->appointment($psychologist, $client, now()->addDays(2));
        $payload = ['type' => 'cancel', 'reason' => 'illness'];

        $this->actingAs($other)->post(route('appointments.change-requests.store', $appointment), $payload)->assertNotFound();
        $this->actingAs($psychologist)->post(route('appointments.change-requests.store', $appointment), $payload)->assertRedirect();
        $this->assertDatabaseHas('appointment_change_requests', ['appointment_id' => $appointment->id, 'requested_by' => $psychologist->id, 'status' => 'pending']);
        $this->assertSame('confirmed', $appointment->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $psychologist->id, 'action' => 'appointment.change_requested']);
        $this->actingAs($psychologist)->post(route('appointments.change-requests.store', $appointment), $payload)->assertSessionHasErrors('type');
        $this->assertDatabaseCount('appointment_change_requests', 1);
    }

    public function test_conflicting_time_off_is_rejected_without_cancelling_existing_appointment(): void
    {
        $psychologist = $this->user('psychologist', 'one@example.test');
        $client = $this->user('client', 'client@example.test');
        $start = now()->addDays(2)->startOfHour();
        $appointment = $this->appointment($psychologist, $client, $start);
        $this->actingAs($psychologist)->post(route('psychologist.availability.exceptions.store'), [
            'starts_at' => $start->format('Y-m-d\TH:i'), 'ends_at' => $start->copy()->addHours(2)->format('Y-m-d\TH:i'), 'type' => 'leave',
        ])->assertSessionHasErrors('starts_at');
        $this->assertDatabaseCount('availability_exceptions', 0);
        $this->assertSame('confirmed', $appointment->fresh()->status);
    }

    public function test_time_off_prevents_booking(): void
    {
        $psychologist = $this->user('psychologist', 'one@example.test');
        $client = $this->user('client', 'client@example.test');
        $start = now()->addDays(2)->startOfDay()->addHours(10);
        $psychologist->psychologistProfile()->create(['verification_status' => 'approved', 'session_price' => 1000, 'session_duration_minutes' => 50]);
        $psychologist->availabilities()->create(['weekday' => $start->dayOfWeek, 'starts_at' => '09:00', 'ends_at' => '12:00', 'is_active' => true]);
        AvailabilityException::create(['psychologist_id' => $psychologist->id, 'starts_at' => $start->copy()->subMinute(), 'ends_at' => $start->copy()->addHour(), 'type' => 'leave']);
        $this->expectException(ValidationException::class);
        app(AppointmentBookingService::class)->book($client, $psychologist->id, $start);
    }

    public function test_weekly_exceptions_are_atomic_and_individually_block_booking(): void
    {
        $psychologist = $this->user('psychologist', 'repeat@example.test');
        $client = $this->user('client', 'repeat-client@example.test');
        $start = now()->addDays(3)->startOfDay()->addHours(10);
        $payload = ['starts_at' => $start->format('Y-m-d\\TH:i'), 'ends_at' => $start->copy()->addHour()->format('Y-m-d\\TH:i'), 'type' => 'leave', 'repeat_weeks' => 3];
        $appointment = $this->appointment($psychologist, $client, $start->copy()->addWeek());
        $this->actingAs($psychologist)->post(route('psychologist.availability.exceptions.store'), $payload)->assertSessionHasErrors('starts_at');
        $this->assertDatabaseCount('availability_exceptions', 0);
        $appointment->update(['status' => 'cancelled']);
        $this->post(route('psychologist.availability.exceptions.store'), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('availability_exceptions', 3);
        $this->assertDatabaseHas('availability_exceptions', ['psychologist_id' => $psychologist->id, 'starts_at' => $start->copy()->addWeeks(2)->format('Y-m-d H:i:s')]);
        $psychologist->psychologistProfile()->create(['verification_status' => 'approved', 'session_price' => 1000, 'session_duration_minutes' => 50]);
        $psychologist->availabilities()->create(['weekday' => $start->dayOfWeek, 'starts_at' => '09:00', 'ends_at' => '12:00', 'is_active' => true]);
        try {
            app(AppointmentBookingService::class)->hold($client, $psychologist->id, $start->copy()->addWeeks(2), (string) \Illuminate\Support\Str::uuid());
            $this->fail('A recurring exception must block a hold.');
        } catch (ValidationException $exception) {
            $this->assertSame('این زمان به دلیل مرخصی یا استثنای برنامه قابل رزرو نیست.', $exception->errors()['starts_at'][0]);
        }
        $third = AvailabilityException::where('psychologist_id', $psychologist->id)->orderBy('starts_at')->get()[2];
        $this->delete(route('psychologist.availability.exceptions.destroy', $third))->assertRedirect();
        $this->assertDatabaseCount('availability_exceptions', 2);
        $hold = app(AppointmentBookingService::class)->hold($client, $psychologist->id, $start->copy()->addWeeks(2), (string) \Illuminate\Support\Str::uuid());
        $this->assertSame('pending_payment', $hold->status);
    }

    public function test_schedule_validity_limits_holds_and_allows_disjoint_rules(): void
    {
        $doctor = $this->user('psychologist', 'validity-doctor@example.test');
        $client = $this->user('client', 'validity-client@example.test');
        $doctor->psychologistProfile()->create(['verification_status' => 'approved', 'session_price' => 1000, 'session_duration_minutes' => 50]);
        $day = now()->addDays(3)->startOfDay()->addHours(10);
        $from = \App\Support\PersianDate::format($day);
        $until = \App\Support\PersianDate::format($day->copy()->addDays(6));
        $payload = ['weekday' => $day->dayOfWeek, 'starts_at' => '09:00', 'ends_at' => '12:00', 'valid_from' => $from, 'valid_until' => $until];
        $this->actingAs($doctor)->post(route('psychologist.availability.store'), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $next = $payload;
        $next['valid_from'] = \App\Support\PersianDate::format($day->copy()->addDays(7));
        $next['valid_until'] = \App\Support\PersianDate::format($day->copy()->addDays(13));
        $this->post(route('psychologist.availability.store'), $next)->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('psychologist.availability.store'), $payload)->assertSessionHasErrors('starts_at');
        $this->assertDatabaseCount('psychologist_availabilities', 2);
        $hold = app(AppointmentBookingService::class)->hold($client, $doctor->id, $day, (string) \Illuminate\Support\Str::uuid());
        $this->assertSame('pending_payment', $hold->status);
        $hold->update(['status' => 'expired']);
        try {
            app(AppointmentBookingService::class)->hold($client, $doctor->id, $day->copy()->addWeeks(2), (string) \Illuminate\Support\Str::uuid());
            $this->fail('A date outside both validity ranges must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame('این زمان در برنامهٔ کاری روان‌شناس نیست.', $exception->errors()['starts_at'][0]);
        }
    }

    public function test_hold_can_end_exactly_at_working_hours_boundary(): void
    {
        $doctor = $this->user('psychologist', 'boundary-doctor@example.test');
        $client = $this->user('client', 'boundary-client@example.test');
        $start = now()->addDays(3)->startOfDay()->addHours(10);
        $doctor->psychologistProfile()->create(['verification_status' => 'approved', 'session_price' => 1000, 'session_duration_minutes' => 60]);
        $doctor->availabilities()->create(['weekday' => $start->dayOfWeek, 'starts_at' => '09:00', 'ends_at' => '11:00', 'is_active' => true]);
        $hold = app(AppointmentBookingService::class)->hold($client, $doctor->id, $start, (string) \Illuminate\Support\Str::uuid());
        $this->assertSame('pending_payment', $hold->status);
    }

    public function test_schedule_removal_rejects_an_active_appointment_and_preserves_it(): void
    {
        $doctor = $this->user('psychologist', 'delete-doctor@example.test');
        $other = $this->user('psychologist', 'delete-other@example.test');
        $client = $this->user('client', 'delete-client@example.test');
        $start = now()->addDays(3)->startOfDay()->addHours(10);
        $rule = $doctor->availabilities()->create(['weekday' => $start->dayOfWeek, 'starts_at' => '09:00', 'ends_at' => '11:00', 'is_active' => true]);
        $appointment = $this->appointment($doctor, $client, $start);
        $url = route('psychologist.availability.destroy', $rule);
        $this->actingAs($other)->delete($url)->assertNotFound();
        $this->actingAs($doctor)->delete($url)->assertSessionHasErrors('availability');
        $this->assertDatabaseHas('psychologist_availabilities', ['id' => $rule->id]);
        $this->assertSame('confirmed', $appointment->fresh()->status);
        $appointment->update(['status' => 'cancelled']);
        $this->delete($url)->assertRedirect();
        $this->assertDatabaseMissing('psychologist_availabilities', ['id' => $rule->id]);
    }

    public function test_overlapping_weekly_hours_are_rejected(): void
    {
        $psychologist = $this->user('psychologist', 'one@example.test');
        $psychologist->availabilities()->create(['weekday' => 1, 'starts_at' => '09:00', 'ends_at' => '11:00', 'is_active' => true]);
        $this->actingAs($psychologist)->post(route('psychologist.availability.store'), ['weekday' => 1, 'starts_at' => '10:00', 'ends_at' => '12:00'])->assertSessionHasErrors('starts_at');
        $this->assertDatabaseCount('psychologist_availabilities', 1);
    }
}
