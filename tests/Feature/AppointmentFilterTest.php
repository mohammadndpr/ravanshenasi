<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentChangeRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentFilterTest extends TestCase
{
    use RefreshDatabase;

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
