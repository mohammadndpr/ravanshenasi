<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Services\InAppNotifications;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireAppointmentHolds extends Command
{
    protected $signature = 'appointments:expire-holds';
    protected $description = 'Expire unpaid temporary holds whose deadline has passed';

    public function handle(): int
    {
        $now = now();
        Appointment::query()->where('status', 'pending_payment')->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<=', $now)->select('id')->chunkById(100, function ($appointments) use ($now): void {
                foreach ($appointments as $candidate) {
                    DB::transaction(function () use ($candidate, $now): void {
                        $appointment = Appointment::query()->lockForUpdate()->find($candidate->id);
                        if (! $appointment || $appointment->status !== 'pending_payment' || ! $appointment->hold_expires_at
                            || $appointment->hold_expires_at->greaterThan($now)) {
                            return;
                        }
                        $appointment->status = 'expired';
                        $appointment->save();
                        DB::table('appointment_events')->insert(['appointment_id' => $appointment->id, 'actor_id' => null,
                            'action' => 'hold_expired', 'before_status' => 'pending_payment', 'after_status' => 'expired', 'created_at' => $now]);
                        InAppNotifications::sendOnce($appointment->client_id, 'hold_expired', 'hold-expired:'.$appointment->id.':'.$appointment->client_id);
                    });
                }
            });
        return self::SUCCESS;
    }
}
