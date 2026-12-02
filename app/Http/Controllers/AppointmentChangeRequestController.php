<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentChangeRequest;
use App\Models\AppointmentChangeEvent;
use App\Services\AuditLog;
use App\Services\InAppNotifications;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AppointmentChangeRequestController extends Controller
{
    public function store(Request $request, Appointment $appointment): RedirectResponse
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
        abort_unless($appointment->psychologist_id === $request->user()->id, 404);

        $data = $request->validate([
            'type' => ['required', Rule::in(['cancel', 'reschedule'])],
            'proposed_starts_at' => ['nullable', 'required_if:type,reschedule', 'date_format:Y-m-d\TH:i', 'after:now'],
            'reason' => ['required', Rule::in(['client_request', 'schedule_change', 'illness', 'technical', 'other'])],
            'explanation' => ['nullable', 'required_if:reason,other', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($appointment, $request, $data): void {
            $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            abort_unless($locked->psychologist_id === $request->user()->id, 404);
            if ($locked->status !== 'confirmed' || ! $locked->starts_at->isFuture()) {
                throw ValidationException::withMessages(['type' => 'فقط برای نوبت تأییدشدهٔ آینده می‌توان درخواست ثبت کرد.']);
            }
            if (AppointmentChangeRequest::query()->where('appointment_id', $locked->id)->whereIn('status', ['pending', 'under_review'])->exists()) {
                throw ValidationException::withMessages(['type' => 'برای این نوبت یک درخواست در حال بررسی وجود دارد.']);
            }
            $changeRequest = AppointmentChangeRequest::create($data + [
                'appointment_id' => $locked->id,
                'requested_by' => $request->user()->id,
                'status' => 'pending',
            ]);
            AppointmentChangeEvent::create(['appointment_change_request_id' => $changeRequest->id, 'actor_id' => $request->user()->id, 'before_status' => null, 'after_status' => 'pending', 'created_at' => now()]);
            AuditLog::record($request->user(), 'appointment.change_requested', 'appointment_change_request', $changeRequest->id);
            User::query()->where('role', 'admin')->where('is_active', true)->eachById(fn (User $admin) => InAppNotifications::send($admin->id, 'appointment_change_requested'));
        });

        return back()->with('status', 'درخواست ثبت شد و در انتظار بررسی است؛ نوبت و پرداخت هنوز تغییری نکرده‌اند.');
    }
}
