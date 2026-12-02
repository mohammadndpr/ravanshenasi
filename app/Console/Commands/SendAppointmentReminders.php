<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\User;
use App\Services\InAppNotifications;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:send-reminders';
    protected $description = 'Create one in-app reminder per participant for confirmed appointments within one hour';

    public function handle(): int
    {
        $now = now();
        Appointment::query()->where('status', 'confirmed')->where('starts_at', '>', $now)
            ->where('starts_at', '<=', $now->copy()->addHour())->select('id')
            ->chunkById(100, function ($appointments) use ($now): void {
                foreach ($appointments as $candidate) {
                    DB::transaction(function () use ($candidate, $now): void {
                        $appointment = Appointment::query()->lockForUpdate()
                            ->with(['client.notificationPreference', 'psychologist.notificationPreference'])->find($candidate->id);
                        if (! $appointment || $appointment->status !== 'confirmed'
                            || ! $appointment->starts_at->greaterThan($now) || $appointment->starts_at->greaterThan($now->copy()->addHour())) {
                            return;
                        }
                        foreach ([$appointment->client, $appointment->psychologist] as $participant) {
                            if (! $participant instanceof User || ! $participant->is_active) {
                                continue;
                            }
                            $preference = $participant->notificationPreference;
                            if ($preference && (! $preference->reminders_enabled || $preference->isQuietAt($now))) {
                                continue;
                            }
                            InAppNotifications::sendOnce($participant->id, 'appointment_reminder', 'appointment-reminder:'.$appointment->id.':'.$participant->id);
                        }
                    });
                }
            });
        return self::SUCCESS;
    }
}
