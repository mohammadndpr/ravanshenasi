<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentChangeRequest;
use App\Models\User;
use App\Models\ClinicalCase;
use App\Models\SessionNote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancel_dialog_is_only_shown_for_future_confirmed_appointments(): void
    {
        $doctor = User::create(['name' => 'Doctor', 'email' => 'dialog-doctor@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $client = User::create(['name' => 'Client', 'email' => 'dialog-client@example.test', 'password' => 'password123', 'role' => 'client', 'is_active' => true]);
        $start = now()->addDay()->startOfHour();
        $future = Appointment::create(['psychologist_id' => $doctor->id, 'client_id' => $client->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHour(), 'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT']);
        $pastStart = now()->subDay()->startOfHour();
        $past = Appointment::create(['psychologist_id' => $doctor->id, 'client_id' => $client->id, 'starts_at' => $pastStart, 'ends_at' => $pastStart->copy()->addHour(), 'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT']);

        $this->actingAs($doctor)->get(route('appointments.index'))
            ->assertOk()->assertSee('cancel-request-'.$future->id)->assertDontSee('cancel-request-'.$past->id)
            ->assertSee('appointment-change-'.$future->id)->assertDontSee('appointment-change-'.$past->id)
            ->assertSee('زمان فعلی نوبت')
            ->assertSee('نوبت و پرداخت در این مرحله تغییر نمی‌کنند.');
        $this->actingAs($client)->get(route('appointments.index'))->assertOk()->assertDontSee('cancel-request-'.$future->id);
    }

    public function test_cancellation_date_filter_uses_recorded_events_and_is_scoped(): void
    {
        $doctor = User::create(['name' => 'Doctor', 'email' => 'cancel-doctor@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $other = User::create(['name' => 'Other', 'email' => 'cancel-other@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $client = User::create(['name' => 'Client', 'email' => 'cancel-client@example.test', 'password' => 'password123', 'role' => 'client', 'is_active' => true]);
        $start = now()->addDay();
        $make = fn ($owner) => Appointment::create(['psychologist_id' => $owner->id, 'client_id' => $client->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHour(), 'status' => 'cancelled', 'price' => 1000, 'currency' => 'IRT']);
        $match = $make($doctor);
        $noEvent = $make($doctor);
        $outside = $make($other);
        foreach ([$match, $outside] as $appointment) {
            \Illuminate\Support\Facades\DB::table('appointment_events')->insert(['appointment_id' => $appointment->id, 'actor_id' => $client->id, 'action' => 'hold_released', 'before_status' => 'pending_payment', 'after_status' => 'cancelled', 'created_at' => '2025-03-21 12:00:00']);
        }
        $this->actingAs($doctor)->get(route('appointments.index', ['cancelled_from' => '1404/01/01', 'cancelled_until' => '1404/01/01']))
            ->assertOk()->assertViewHas('appointments', fn ($appointments) => $appointments->pluck('id')->all() === [$match->id]);
        $this->get(route('appointments.index', ['cancelled_from' => '1404/01/02', 'cancelled_until' => '1404/01/01']))->assertSessionHasErrors('cancelled_until');
        $this->assertDatabaseMissing('appointment_events', ['appointment_id' => $noEvent->id]);
    }

    public function test_out_of_hours_filter_uses_current_active_schedule_and_respects_scope(): void
    {
        $doctor = User::create(['name' => 'Doctor', 'email' => 'hours-doctor@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $other = User::create(['name' => 'Other', 'email' => 'hours-other@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $client = User::create(['name' => 'Client', 'email' => 'hours-client@example.test', 'password' => 'password123', 'role' => 'client', 'is_active' => true]);
        $day = now()->next(\Illuminate\Support\Carbon::MONDAY)->startOfDay();
        $doctor->availabilities()->create(['weekday' => 1, 'starts_at' => '09:00', 'ends_at' => '12:00', 'is_active' => true]);
        $make = fn ($owner, $start, $end) => Appointment::create(['psychologist_id' => $owner->id, 'client_id' => $client->id, 'starts_at' => $start, 'ends_at' => $end, 'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT']);
        $inside = $make($doctor, $day->copy()->addHours(9), $day->copy()->addHours(10));
        $outside = $make($doctor, $day->copy()->addHours(11)->addMinutes(30), $day->copy()->addHours(12)->addMinutes(30));
        $make($other, $day->copy()->addHours(13), $day->copy()->addHours(14));
        $this->actingAs($doctor)->get(route('appointments.index', ['out_of_hours' => '1']))
            ->assertOk()->assertViewHas('appointments', fn ($appointments) => $appointments->pluck('id')->all() === [$outside->id]);
        $this->actingAs($client)->get(route('appointments.index', ['out_of_hours' => '1']))->assertForbidden();
        $doctor->availabilities()->update(['valid_from' => $day->copy()->addWeek()->toDateString()]);
        $this->actingAs($doctor)->get(route('appointments.index', ['out_of_hours' => '1']))
            ->assertOk()->assertViewHas('appointments', fn ($appointments) => $appointments->pluck('id')->all() === [$outside->id, $inside->id]);
        $doctor->availabilities()->update(['valid_from' => $day->toDateString(), 'valid_until' => $day->toDateString()]);
        $this->get(route('appointments.index', ['out_of_hours' => '1']))
            ->assertOk()->assertViewHas('appointments', fn ($appointments) => $appointments->pluck('id')->all() === [$outside->id]);
        $doctor->availabilities()->update(['is_active' => false]);
        $this->actingAs($doctor)->get(route('appointments.index', ['out_of_hours' => '1']))
            ->assertOk()->assertViewHas('appointments', fn ($appointments) => $appointments->pluck('id')->all() === [$outside->id, $inside->id]);
    }

    public function test_needs_note_filter_is_scoped_to_open_cases_and_latest_note(): void
    {
        $psychologist = User::create(['name' => 'Doctor', 'email' => 'note-doctor@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $client = User::create(['name' => 'Client', 'email' => 'note-client@example.test', 'password' => 'password123', 'role' => 'client', 'is_active' => true]);
        $closedClient = User::create(['name' => 'Closed', 'email' => 'closed-client@example.test', 'password' => 'password123', 'role' => 'client', 'is_active' => true]);
        $case = ClinicalCase::create(['client_id' => $client->id, 'psychologist_id' => $psychologist->id, 'status' => 'open']);
        ClinicalCase::create(['client_id' => $closedClient->id, 'psychologist_id' => $psychologist->id, 'status' => 'closed']);
        $make = fn ($person, $time) => Appointment::create(['psychologist_id' => $psychologist->id, 'client_id' => $person->id, 'starts_at' => $time, 'ends_at' => $time->copy()->addHour(), 'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT']);
        $start = now()->subDays(3)->startOfHour();
        $none = $make($client, $start);
        $amended = $make($client, $start);
        $finished = $make($client, $start);
        $make($closedClient, $start);
        $make($client, now()->addDay());
        $note = fn ($appointment, $version, $status) => SessionNote::create(['clinical_case_id' => $case->id, 'appointment_id' => $appointment->id, 'author_id' => $psychologist->id, 'version' => $version, 'status' => $status, 'content' => ['focus' => 'private']]);
        $note($amended, 1, 'final');
        $note($amended, 2, 'draft');
        $note($finished, 1, 'final');

        $this->actingAs($psychologist)->get(route('appointments.index', ['needs_note' => '1']))
            ->assertOk()->assertViewHas('appointments', fn ($appointments) => $appointments->pluck('id')->all() === [$amended->id, $none->id]);
        $this->withSession(['sensitive_reauth' => null])->get(route('appointments.index', ['needs_note' => '1']))->assertRedirect(route('psychologist.reauthenticate'));
        $this->actingAs($client)->get(route('appointments.index', ['needs_note' => '1']))->assertForbidden();
        config(['app.clinical_case_access_enabled' => false]);
        $this->actingAs($psychologist)->get(route('appointments.index', ['needs_note' => '1']))->assertStatus(423);
    }

    public function test_combined_change_filters_match_one_request_and_remain_scoped(): void
    {
        $psychologist = User::create(['name' => 'First', 'email' => 'first@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $other = User::create(['name' => 'Other', 'email' => 'other@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $client = User::create(['name' => 'Client', 'email' => 'client@example.test', 'password' => 'password123', 'role' => 'client', 'is_active' => true]);
        $start = now()->addDays(3)->startOfHour();
        $makeAppointment = fn (User $owner) => Appointment::create([
            'psychologist_id' => $owner->id, 'client_id' => $client->id,
            'starts_at' => $start, 'ends_at' => $start->copy()->addHour(),
            'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT',
        ]);
        $split = $makeAppointment($psychologist);
        $match = $makeAppointment($psychologist);
        $outside = $makeAppointment($other);
        $review = $makeAppointment($psychologist);
        $closed = $makeAppointment($psychologist);
        $change = fn ($appointment, $owner, $type, $status, $reason) => AppointmentChangeRequest::create([
            'appointment_id' => $appointment->id, 'requested_by' => $owner->id,
            'type' => $type, 'status' => $status, 'reason' => $reason,
        ]);
        $change($split, $psychologist, 'cancel', 'rejected', 'technical');
        $change($split, $psychologist, 'reschedule', 'pending', 'illness');
        $change($match, $psychologist, 'cancel', 'pending', 'technical');
        $change($outside, $other, 'cancel', 'pending', 'technical');
        $change($review, $psychologist, 'cancel', 'under_review', 'technical');
        $change($closed, $psychologist, 'cancel', 'rejected', 'technical');

        $response = $this->actingAs($psychologist)->get(route('appointments.index', [
            'change_type' => 'cancel', 'change_status' => 'pending', 'change_reason' => 'technical',
        ]))->assertOk();

        $this->assertSame([$match->id], $response->viewData('appointments')->pluck('id')->all());
        $this->actingAs($psychologist)->get(route('appointments.index', ['change_status' => 'open', 'change_type' => 'cancel']))
            ->assertOk()->assertViewHas('appointments', fn ($appointments) => $appointments->pluck('id')->all() === [$review->id, $match->id]);
        $this->actingAs($psychologist)->get(route('appointments.index'))
            ->assertOk()->assertViewHas('appointments', fn ($appointments) => $appointments->pluck('id')->all() === [$closed->id, $review->id, $match->id, $split->id]);
    }
}
