<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AvailabilityException;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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

            if ($startsAt->lessThanOrEqualTo(now()->addHour())) {
                throw ValidationException::withMessages([
                    'starts_at' => 'نوبت باید دست‌کم یک ساعت بعد از زمان فعلی باشد.',
                ]);
            }

            $endsAt = $startsAt->copy()->addMinutes($profile->session_duration_minutes);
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

            $unavailable = AvailabilityException::query()
                ->where('psychologist_id', $psychologist->id)
                ->where('starts_at', '<', $endsAt)
                ->where('ends_at', '>', $startsAt)->exists();
            if ($unavailable) {
                throw ValidationException::withMessages(['starts_at' => 'این زمان به دلیل مرخصی یا استثنای برنامه قابل رزرو نیست.']);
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

            // The center's payout, refund, and settlement rules are not configured.
            // Fail closed rather than transfer funds directly to the counselor.
            throw ValidationException::withMessages([
                'starts_at' => 'رزرو پرداختی تا تکمیل تنظیمات مالی مرکز موقتاً در دسترس نیست.',
            ]);

        });
    }
}
