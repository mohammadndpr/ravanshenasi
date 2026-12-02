<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AvailabilityException;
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
                ->where(fn ($q) => $q->whereNull('valid_from')->orWhereDate('valid_from', '<=', $startsAt->toDateString()))
                ->where(fn ($q) => $q->whereNull('valid_until')->orWhereDate('valid_until', '>=', $startsAt->toDateString()))
                ->whereRaw('time(starts_at) <= time(?)', [$startsAt->format('H:i:s')])
                ->whereRaw('time(ends_at) >= time(?)', [$endsAt->format('H:i:s')])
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

            $gap = max(0, min(120, (int) $profile->session_gap_minutes));
            $hasConflict = Appointment::query()
                ->where('psychologist_id', $psychologist->id)
                ->whereIn('status', ['confirmed', 'completed'])
                ->where('starts_at', '<', $endsAt->copy()->addMinutes($gap))
                ->where('ends_at', '>', $startsAt->copy()->subMinutes($gap))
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
    /** A non-financial hold; it never confirms a booking or transfers money. */
    public function hold(User $client, int $psychologistId, Carbon $startsAt, string $key): Appointment
    {
        if (! Str::isUuid($key)) {
            throw ValidationException::withMessages(['booking_key' => 'شناسهٔ درخواست معتبر نیست؛ صفحه را تازه‌سازی کنید.']);
        }
        return DB::transaction(function () use ($client, $psychologistId, $startsAt, $key): Appointment {
            $users = User::query()->whereIn('id', [$client->id, $psychologistId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $lockedClient = $users->get($client->id);
            $psychologist = $users->get($psychologistId);
            abort_unless($lockedClient && $lockedClient->is_active && $lockedClient->role === 'client', 403);
            abort_unless($psychologist && $psychologist->is_active && $psychologist->isPsychologist(), 404);
            $existing = Appointment::query()->where('client_id', $client->id)->where('booking_key', $key)->first();
            if ($existing) {
                if ($existing->psychologist_id !== $psychologistId || ! $existing->starts_at->equalTo($startsAt)) {
                    throw ValidationException::withMessages(['booking_key' => 'این درخواست قبلاً برای زمان دیگری استفاده شده است.']);
                }
                return $existing;
            }
            $now = now();
            if (Appointment::query()->where('client_id', $client->id)->where('status', 'pending_payment')
                ->where(fn ($query) => $query->whereNull('hold_expires_at')->orWhere('hold_expires_at', '>', $now))->exists()) {
                throw ValidationException::withMessages(['starts_at' => 'یک رزرو موقت فعال دارید؛ ابتدا تا پایان آن صبر کنید.']);
            }
            $profile = $psychologist->psychologistProfile()->where('verification_status', 'approved')->where('accepting_clients', true)->first();
            if (! $profile) {
                throw ValidationException::withMessages(['starts_at' => 'این مشاور در حال حاضر نوبت جدید نمی‌پذیرد.']);
            }
            if ($profile->session_price < 1 || $profile->session_duration_minutes < 1) {
                throw ValidationException::withMessages(['starts_at' => 'تعرفه یا مدت جلسه هنوز تنظیم نشده است.']);
            }
            if ($startsAt->lessThanOrEqualTo($now->copy()->addHour())) {
                throw ValidationException::withMessages(['starts_at' => 'نوبت باید دست‌کم یک ساعت بعد از زمان فعلی باشد.']);
            }
            $endsAt = $startsAt->copy()->addMinutes($profile->session_duration_minutes);
            if (! $startsAt->isSameDay($endsAt) || ! $psychologist->availabilities()->where('weekday', $startsAt->dayOfWeek)
                ->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('valid_from')->orWhereDate('valid_from', '<=', $startsAt->toDateString()))
                ->where(fn ($q) => $q->whereNull('valid_until')->orWhereDate('valid_until', '>=', $startsAt->toDateString()))
                ->whereRaw('time(starts_at) <= time(?)', [$startsAt->format('H:i:s')])->whereRaw('time(ends_at) >= time(?)', [$endsAt->format('H:i:s')])->exists()) {
                throw ValidationException::withMessages(['starts_at' => 'این زمان در برنامهٔ کاری روان‌شناس نیست.']);
            }
            if (AvailabilityException::query()->where('psychologist_id', $psychologistId)->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt)->exists()) {
                throw ValidationException::withMessages(['starts_at' => 'این زمان به دلیل مرخصی یا استثنای برنامه قابل رزرو نیست.']);
            }
            $gap = max(0, min(120, (int) $profile->session_gap_minutes));
            $conflict = Appointment::query()->where('psychologist_id', $psychologistId)
                ->where('starts_at', '<', $endsAt->copy()->addMinutes($gap))->where('ends_at', '>', $startsAt->copy()->subMinutes($gap))
                ->where(fn ($query) => $query->whereIn('status', ['confirmed', 'completed'])
                    ->orWhere(fn ($pending) => $pending->where('status', 'pending_payment')
                        ->where(fn ($expiry) => $expiry->whereNull('hold_expires_at')->orWhere('hold_expires_at', '>', $now))))->exists();
            if ($conflict) {
                throw ValidationException::withMessages(['starts_at' => 'این زمان قبلاً رزرو شده یا موقتاً نگه داشته شده است.']);
            }
            $duration = max(1, min(30, (int) config('booking.hold_minutes', 10)));
            $appointment = Appointment::create(['client_id' => $client->id, 'psychologist_id' => $psychologistId,
                'starts_at' => $startsAt, 'ends_at' => $endsAt, 'status' => 'pending_payment', 'price' => $profile->session_price,
                'currency' => $profile->currency, 'booking_key' => $key, 'hold_expires_at' => $now->copy()->addMinutes($duration)]);
            DB::table('appointment_events')->insert(['appointment_id' => $appointment->id, 'actor_id' => $client->id,
                'action' => 'hold_created', 'before_status' => null, 'after_status' => 'pending_payment', 'created_at' => $now]);
            AuditLog::record($lockedClient, 'appointment.hold_created', 'appointment', $appointment->id);
            return $appointment;
        }, 3);
    }

}
