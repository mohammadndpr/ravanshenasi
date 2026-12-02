<?php

namespace App\Http\Controllers;

use App\Models\PsychologistAvailability;
use App\Models\Appointment;
use App\Models\AvailabilityException;
use App\Models\User;
use App\Services\AuditLog;
use App\Support\PersianDate;
use InvalidArgumentException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PsychologistAvailabilityController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);

        $availabilities = $request->user()->availabilities()->orderBy('weekday')->orderBy('starts_at')->get();

        $exceptions = AvailabilityException::query()->where('psychologist_id', $request->user()->id)->where('ends_at', '>', now())->orderBy('starts_at')->get();

        return view('psychologists.availability', compact('availabilities', 'exceptions'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);

        $data = $request->validate([
            'weekday' => ['required', 'integer', 'between:0,6'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'valid_from' => ['nullable', 'string', 'max:20'],
            'valid_until' => ['nullable', 'string', 'max:20'],
        ]);

        foreach (['valid_from', 'valid_until'] as $field) {
            try {
                $data[$field] = filled($data[$field] ?? null) ? PersianDate::parse($data[$field])->toDateString() : null;
            } catch (InvalidArgumentException $exception) {
                throw ValidationException::withMessages([$field => $exception->getMessage()]);
            }
        }
        if ($data['valid_from'] && $data['valid_until'] && $data['valid_from'] > $data['valid_until']) {
            throw ValidationException::withMessages(['valid_until' => 'پایان اعتبار نباید پیش از شروع آن باشد.']);
        }

        DB::transaction(function () use ($request, $data): void {
            User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $conflict = $request->user()->availabilities()->where('weekday', $data['weekday'])
                ->where('is_active', true)->where('starts_at', '<', $data['ends_at'])
                ->where('ends_at', '>', $data['starts_at'])
                ->when($data['valid_until'], fn ($q, $until) => $q->where(fn ($dates) => $dates->whereNull('valid_from')->orWhereDate('valid_from', '<=', $until)))
                ->when($data['valid_from'], fn ($q, $from) => $q->where(fn ($dates) => $dates->whereNull('valid_until')->orWhereDate('valid_until', '>=', $from)))
                ->exists();
            if ($conflict) {
                throw ValidationException::withMessages(['starts_at' => 'این بازه با برنامهٔ کاری موجود تداخل دارد.']);
            }
            $availability = $request->user()->availabilities()->create($data + ['is_active' => true]);
            AuditLog::record($request->user(), 'availability.created', 'psychologist_availability', $availability->id);
        });

        return back()->with('status', 'زمان کاری به برنامهٔ هفتگی اضافه شد.');
    }

    public function destroy(Request $request, PsychologistAvailability $availability): RedirectResponse
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
        abort_unless($availability->psychologist_id === $request->user()->id, 404);

        DB::transaction(function () use ($request, $availability): void {
            User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $availability = PsychologistAvailability::query()->where('psychologist_id', $request->user()->id)
                ->lockForUpdate()->findOrFail($availability->id);
            if ($availability->is_active) {
                $active = Appointment::query()->where('psychologist_id', $request->user()->id)
                    ->where('ends_at', '>', now())
                    ->where(fn ($query) => $query->where('status', 'confirmed')
                        ->orWhere(fn ($pending) => $pending->where('status', 'pending_payment')
                            ->where(fn ($expiry) => $expiry->whereNull('hold_expires_at')->orWhere('hold_expires_at', '>', now()))))
                    ->lazyById(100);
                foreach ($active as $appointment) {
                    $start = $appointment->starts_at;
                    $end = $appointment->ends_at;
                    $date = $start->toDateString();
                    $ruleStart = strlen($availability->starts_at) >= 8 ? substr($availability->starts_at, 0, 8) : substr($availability->starts_at, 0, 5).':00';
                    $ruleEnd = strlen($availability->ends_at) >= 8 ? substr($availability->ends_at, 0, 8) : substr($availability->ends_at, 0, 5).':00';
                    if (! $start->isSameDay($end) || $start->dayOfWeek !== $availability->weekday
                        || ($availability->valid_from && $date < $availability->valid_from->toDateString())
                        || ($availability->valid_until && $date > $availability->valid_until->toDateString())
                        || $start->format('H:i:s') < $ruleStart || $end->format('H:i:s') > $ruleEnd) {
                        continue;
                    }
                    $alternative = PsychologistAvailability::query()->where('psychologist_id', $request->user()->id)
                        ->whereKeyNot($availability->id)->where('is_active', true)->where('weekday', $start->dayOfWeek)
                        ->where(fn ($q) => $q->whereNull('valid_from')->orWhereDate('valid_from', '<=', $date))
                        ->where(fn ($q) => $q->whereNull('valid_until')->orWhereDate('valid_until', '>=', $date))
                        ->whereRaw('time(starts_at) <= time(?)', [$start->format('H:i:s')])
                        ->whereRaw('time(ends_at) >= time(?)', [$end->format('H:i:s')])->exists();
                    if (! $alternative) {
                        throw ValidationException::withMessages(['availability' => 'این برنامه نوبت فعال دارد؛ ابتدا برای تغییر نوبت اقدام کنید.']);
                    }
                }
            }
            AuditLog::record($request->user(), 'availability.deleted', 'psychologist_availability', $availability->id);
            $availability->delete();
        }, 3);

        return back()->with('status', 'زمان کاری حذف شد.');
    }
}
