<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AvailabilityException;
use App\Models\User;
use App\Services\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AvailabilityExceptionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
        $data = $request->validate([
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now'],
            'ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'type' => ['required', Rule::in(['leave', 'holiday', 'training', 'personal'])],
            'repeat_weeks' => ['nullable', 'integer', 'min:1', 'max:52'],
        ]);

        $data['starts_at'] = Carbon::createFromFormat('Y-m-d\TH:i', $data['starts_at']);
        $data['ends_at'] = Carbon::createFromFormat('Y-m-d\TH:i', $data['ends_at']);

        $weeks = (int) ($data['repeat_weeks'] ?? 1);
        unset($data['repeat_weeks']);
        if ($weeks > 1 && $data['ends_at']->greaterThan($data['starts_at']->copy()->addWeek())) {
            throw ValidationException::withMessages(['ends_at' => 'مدت بازهٔ تکراری نمی‌تواند بیش از یک هفته باشد.']);
        }

        DB::transaction(function () use ($request, $data, $weeks): void {
            User::query()->lockForUpdate()->findOrFail($request->user()->id);
            for ($week = 0; $week < $weeks; $week++) {
                $occurrence = $data;
                $occurrence['starts_at'] = $data['starts_at']->copy()->addWeeks($week);
                $occurrence['ends_at'] = $data['ends_at']->copy()->addWeeks($week);
                $conflicts = Appointment::query()->where('psychologist_id', $request->user()->id)
                    ->where(fn ($query) => $query->where('status', 'confirmed')->orWhere(fn ($pending) => $pending->where('status', 'pending_payment')
                        ->where(fn ($expiry) => $expiry->whereNull('hold_expires_at')->orWhere('hold_expires_at', '>', now()))))
                    ->where('starts_at', '<', $occurrence['ends_at'])->where('ends_at', '>', $occurrence['starts_at'])->count();
                if ($conflicts) {
                    throw ValidationException::withMessages(['starts_at' => "تکرار شمارهٔ ".($week + 1)." با {$conflicts} نوبت تداخل دارد؛ هیچ بازه‌ای ثبت نشد."]);
                }
                $exception = AvailabilityException::create($occurrence + ['psychologist_id' => $request->user()->id]);
                AuditLog::record($request->user(), 'availability.exception_created', 'availability_exception', $exception->id);
            }
        });

        return back()->with('status', 'بازهٔ غیرقابل رزرو ثبت شد.');
    }

    public function destroy(Request $request, AvailabilityException $exception): RedirectResponse
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
        abort_unless($exception->psychologist_id === $request->user()->id, 404);
        DB::transaction(function () use ($request, $exception): void {
            AuditLog::record($request->user(), 'availability.exception_deleted', 'availability_exception', $exception->id);
            $exception->delete();
        });

        return back()->with('status', 'بازهٔ غیرقابل رزرو حذف شد.');
    }
}
