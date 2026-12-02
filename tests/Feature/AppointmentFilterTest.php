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
