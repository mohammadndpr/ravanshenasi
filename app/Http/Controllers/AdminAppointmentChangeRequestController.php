<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentChangeEvent;
use App\Models\AppointmentChangeRequest;
use App\Services\AuditLog;
use App\Services\InAppNotifications;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminAppointmentChangeRequestController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->is_active && $request->user()->isAdministrator(), 403);
        $requests = AppointmentChangeRequest::query()->with(['appointment.client:id,name', 'requester:id,name', 'events.actor:id,name'])
            ->orderByDesc('id')->paginate(30);
        return response()->view('admin.appointment-change-requests', compact('requests'))->header('Cache-Control', 'no-store, private');
    }

    public function update(Request $request, AppointmentChangeRequest $changeRequest): RedirectResponse
    {
        abort_unless($request->user()->is_active && $request->user()->isAdministrator(), 403);
        $data = $request->validate([
            'status' => ['required', Rule::in(['under_review', 'rejected'])],
            'review_note' => ['nullable', 'required_if:status,rejected', 'string', 'max:1000'],
        ]);
        DB::transaction(function () use ($request, $changeRequest, $data): void {
            // Lock in the same order as creation, so a review cannot race a new request.
            Appointment::query()->lockForUpdate()->findOrFail($changeRequest->appointment_id);
            $changeRequest = AppointmentChangeRequest::query()->lockForUpdate()->findOrFail($changeRequest->id);
            if ($changeRequest->status === $data['status']) {
                return;
            }
            abort_unless(in_array($changeRequest->status, ['pending', 'under_review'], true), 409);
            $before = $changeRequest->status;
            $changeRequest->update(['status' => $data['status'], 'reviewed_by' => $request->user()->id,
                'review_note' => $data['review_note'] ?? null, 'reviewed_at' => now()]);
            AppointmentChangeEvent::create(['appointment_change_request_id' => $changeRequest->id, 'actor_id' => $request->user()->id,
                'before_status' => $before, 'after_status' => $data['status'], 'created_at' => now()]);
            AuditLog::record($request->user(), 'appointment.change_request_reviewed', 'appointment_change_request', $changeRequest->id);
            InAppNotifications::send($changeRequest->requested_by, 'appointment_change_updated');
        });
        return back()->with('status', 'وضعیت درخواست ثبت شد؛ زمان نوبت و پرداخت تغییری نکرده‌اند.');
    }
}
