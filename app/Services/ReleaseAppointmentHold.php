<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReleaseAppointmentHold
{
    /** Release only a hold created by the non-financial booking flow. */
    public function release(User $client, int $appointmentId): bool
    {
        abort_unless($client->is_active && $client->role === 'client', 403);

        return DB::transaction(function () use ($client, $appointmentId): bool {
            $appointment = Appointment::query()->lockForUpdate()->findOrFail($appointmentId);
            abort_unless($appointment->client_id === $client->id, 404);
            abort_unless($appointment->booking_key !== null && $appointment->hold_expires_at !== null, 409);
            if ($appointment->status === 'cancelled' && DB::table('appointment_events')
                ->where('appointment_id', $appointment->id)->where('actor_id', $client->id)->where('action', 'hold_released')->exists()) {
                return false;
            }
            // Legacy pending-payment records and confirmed appointments may have financial history.
            abort_unless($appointment->status === 'pending_payment' && $appointment->hold_expires_at->isFuture(), 409);
            $appointment->status = 'cancelled';
            $appointment->save();
            DB::table('appointment_events')->insert(['appointment_id' => $appointment->id, 'actor_id' => $client->id,
                'action' => 'hold_released', 'before_status' => 'pending_payment', 'after_status' => 'cancelled', 'created_at' => now()]);
            AuditLog::record($client, 'appointment.hold_released', 'appointment', $appointment->id);
            return true;
        }, 3);
    }
}
