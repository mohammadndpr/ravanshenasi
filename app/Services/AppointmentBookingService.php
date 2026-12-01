<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AppointmentBookingService
{
    public function book(User $client, int $psychologistId, Carbon $startsAt): Appointment
    {
        return DB::transaction(function () use ($client, $psychologistId, $startsAt): Appointment {
            $psychologist = User::query()->lockForUpdate()->findOrFail($psychologistId);
            $profile = $psychologist->psychologistProfile()
                ->where('verification_status', 'approved')
                ->firstOrFail();

            if ($profile->session_price < 1) {
                throw ValidationException::withMessages([
                    'starts_at' => 'هزینهٔ جلسه هنوز توسط روان‌شناس تنظیم نشده است.',
                ]);
            }

            if ($startsAt->lessThanOrEqualTo(now()->addHour())) {\n                throw ValidationException::withMessages([\n                    'starts_at' => 'نوبت باید دست‌کم یک ساعت بعد از زمان فعلی باشد.',\n                ]);\n            }\n\n            $endsAt = $startsAt->copy()->addMinutes($profile->session_duration_minutes);
            if (! $startsAt->isSameDay($endsAt)) {
                throw ValidationException::withMessages([
                    'starts_at' => 'زمان انتخابی باید در یک روز کاری قرار بگیرد.',
                ]);
            }

            $available = $psychologist->availabilities()
                ->where('weekday', $startsAt->dayOfWeek)
                ->where('is_active', true)
                ->where('starts_at', '<=', $startsAt->format('H:i:s'))
                ->where('ends_at', '>=', $endsAt->format('H:i:s'))
                ->exists();

            if (! $available) {
                throw ValidationException::withMessages([
                    'starts_at' => 'این زمان در برنامهٔ کاری روان‌شناس نیست.',
                ]);
            }

            $hasConflict = Appointment::query()
                ->where('psychologist_id', $psychologist->id)
                ->whereIn('status', ['confirmed', 'completed'])
                ->where('starts_at', '<', $endsAt)
                ->where('ends_at', '>', $startsAt)
                ->exists();

            if ($hasConflict) {
                throw ValidationException::withMessages([
                    'starts_at' => 'این زمان به‌تازگی رزرو شده است. زمان دیگری انتخاب کنید.',
                ]);
            }

            $appointment = Appointment::create([
                'client_id' => $client->id,
                'psychologist_id' => $psychologist->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => 'pending_payment',
                'price' => $profile->session_price,
                'currency' => $profile->currency,
                'jitsi_room' => config('jitsi.room_prefix', 'ravanshenasi').'-'.Str::uuid(),
            ]);

            $client->transfer($psychologist, $profile->session_price, [
                'appointment_id' => $appointment->id,
                'type' => 'psychology_appointment',
            ]);

            $appointment->update(['status' => 'confirmed']);

            return $appointment;
        });
    }
}
