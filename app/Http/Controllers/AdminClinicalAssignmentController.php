<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicalCase;
use App\Services\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminClinicalAssignmentController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->is_active && $request->user()->isAdministrator(), 403);
        $appointments = Appointment::query()->with(['client', 'psychologist'])
            ->whereIn('status', ['confirmed', 'completed'])->orderByDesc('starts_at')->paginate(30);
        return view('admin.clinical-assignments', compact('appointments'));
    }

    public function store(Request $request, Appointment $appointment): RedirectResponse
    {
        abort_unless($request->user()->is_active && $request->user()->isAdministrator(), 403);
        abort_unless((bool) config('app.clinical_case_access_enabled'), 423, 'انتساب پرونده تا تصویب سیاست رضایت مرکز غیرفعال است.');

        DB::transaction(function () use ($request, $appointment): void {
            $appointment = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            abort_unless(in_array($appointment->status, ['confirmed', 'completed'], true), 422);
            $case = ClinicalCase::query()->firstOrCreate([
                'client_id' => $appointment->client_id, 'psychologist_id' => $appointment->psychologist_id,
            ], ['status' => 'open']);
            if ($case->wasRecentlyCreated) {
                AuditLog::record($request->user(), 'clinical_case.assigned', 'clinical_case', $case->id);
            }
        });
        return back()->with('status', 'انتساب پرونده ثبت شد.');
    }
}
