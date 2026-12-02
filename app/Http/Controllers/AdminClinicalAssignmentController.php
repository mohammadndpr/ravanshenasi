<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicalCase;
use App\Models\User;
use App\Services\InAppNotifications;
use App\Services\AuditLog;
use App\Services\CancelPendingReferrals;
use App\Services\CancelPendingAssessments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class AdminClinicalAssignmentController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->is_active && $request->user()->isAdministrator(), 403);
        $appointments = Appointment::query()->with(['client', 'psychologist'])
            ->whereIn('status', ['confirmed', 'completed'])->orderByDesc('starts_at')->paginate(30);
        $cases = ClinicalCase::query()->with(['client:id,name', 'psychologist:id,name'])->orderByDesc('id')->paginate(30, ['*'], 'cases_page');
        return view('admin.clinical-assignments', compact('appointments', 'cases'));
    }

    public function close(Request $request, ClinicalCase $case): RedirectResponse
    {
        abort_unless($request->user()->is_active && $request->user()->isAdministrator(), 403);
        $data = $request->validate(['reason' => ['required', Rule::in(['completed', 'client_request', 'administrative'])]]);
        DB::transaction(function () use ($request, $case, $data): void {
            User::query()->whereKey($case->client_id)->lockForUpdate()->firstOrFail();
            $case = ClinicalCase::query()->lockForUpdate()->findOrFail($case->id);
            abort_unless(in_array($case->status, ['open', 'awaiting_consent'], true), 409);
            CancelPendingReferrals::forCase($case);
            CancelPendingAssessments::forCase($case, $request->user());
            $case->status = 'closed';
            $case->save();
            AuditLog::record($request->user(), 'clinical_case.closed_'.$data['reason'], 'clinical_case', $case->id);
            InAppNotifications::send($case->client_id, 'clinical_consent_updated');
            InAppNotifications::send($case->psychologist_id, 'clinical_consent_updated');
        });
        return back()->with('status', 'پرونده بسته شد. برای بازکردن مجدد، درخواست و رضایت تازه لازم است.');
    }

    public function store(Request $request, Appointment $appointment): RedirectResponse
    {
        abort_unless($request->user()->is_active && $request->user()->isAdministrator(), 403);
        abort_unless((bool) config('app.clinical_case_access_enabled'), 423, 'انتساب پرونده تا تصویب سیاست رضایت مرکز غیرفعال است.');

        DB::transaction(function () use ($request, $appointment): void {
            User::query()->whereKey($appointment->client_id)->lockForUpdate()->firstOrFail();
            $appointment = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            abort_unless(in_array($appointment->status, ['confirmed', 'completed'], true), 422);
            $case = ClinicalCase::query()->firstOrCreate([
                'client_id' => $appointment->client_id, 'psychologist_id' => $appointment->psychologist_id,
            ], ['status' => 'awaiting_consent']);
            $created = $case->wasRecentlyCreated;
            $case = ClinicalCase::query()->lockForUpdate()->findOrFail($case->id);
            if ($created || in_array($case->status, ['consent_declined', 'consent_withdrawn', 'closed'], true)) {
                $case->status = 'awaiting_consent';
                $case->referral_managed = false;
                $case->save();
                AuditLog::record($request->user(), 'clinical_case.consent_requested', 'clinical_case', $case->id);
                InAppNotifications::send($case->client_id, 'clinical_consent_requested');
            }
        });
        return back()->with('status', 'درخواست انتساب ثبت شد؛ دسترسی تا رضایت مراجع باز نمی‌شود.');
    }
}
