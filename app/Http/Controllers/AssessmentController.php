<?php

namespace App\Http\Controllers;

use App\Models\AssessmentAssignment;
use App\Models\ClinicalCase;
use App\Services\AuditLog;
use App\Services\InAppNotifications;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssessmentController extends Controller
{
    public function clientIndex(Request $request): Response
    {
        abort_unless($request->user()->is_active && $request->user()->role === 'client', 403);
        $assessments = AssessmentAssignment::query()->whereHas('clinicalCase', fn ($query) => $query->where('client_id', $request->user()->id))
            ->whereIn('status', ['pending', 'submitted'])->with(['template', 'clinicalCase.psychologist:id,name'])->orderByDesc('id')->paginate(20);
        return response()->view('assessments.client', compact('assessments'))->header('Cache-Control', 'no-store, private');
    }

    public function respond(Request $request, AssessmentAssignment $assessment): RedirectResponse
    {
        abort_unless($request->user()->is_active && $request->user()->role === 'client', 403);
        $data = $request->validate(['decision' => ['required', Rule::in(['submit', 'decline', 'withdraw'])]]);
        DB::transaction(function () use ($request, $assessment, $data): void {
            $caseId = $assessment->clinical_case_id;
            $case = ClinicalCase::query()->lockForUpdate()->findOrFail($caseId);
            $assessment = AssessmentAssignment::query()->lockForUpdate()->with('template')->findOrFail($assessment->id);
            abort_unless($case->client_id === $request->user()->id && $assessment->clinical_case_id === $case->id, 404);
            if ($data['decision'] === 'withdraw') {
                abort_unless($assessment->status === 'submitted', 409);
                $assessment->status = 'withdrawn';
                $assessment->withdrawn_at = now();
            } else {
                abort_unless($case->status === 'open' && $assessment->status === 'pending', 409);
                if ($data['decision'] === 'decline') {
                    $assessment->status = 'declined';
                } else {
                    abort_unless((bool) config('app.clinical_case_access_enabled'), 423);
                    $count = count($assessment->template->questions);
                    $validated = $request->validate(['consent' => ['accepted'], 'responses' => ['required', 'array', 'size:'.$count], 'responses.*' => ['required', 'string', 'max:10000']]);
                    if (array_keys($validated['responses']) !== range(0, $count - 1)) {
                        throw ValidationException::withMessages(['responses' => 'پاسخ همهٔ سؤال‌ها را وارد کنید.']);
                    }
                    $assessment->responses = $validated['responses'];
                    $assessment->consent_version = '1';
                    $assessment->consented_at = now();
                    $assessment->submitted_at = now();
                    $assessment->status = 'submitted';
                }
            }
            $assessment->save();
            AuditLog::record($request->user(), 'assessment.'.$assessment->status, 'assessment_assignment', $assessment->id);
            InAppNotifications::send($case->psychologist_id, 'assessment_updated');
        });
        return back()->with('status', 'پاسخ شما ثبت شد.');
    }

    public function counselorIndex(Request $request): Response
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
        abort_unless((bool) config('app.clinical_case_access_enabled'), 423);
        $assessments = AssessmentAssignment::query()->where('status', 'submitted')
            ->whereHas('clinicalCase', fn ($query) => $query->where('psychologist_id', $request->user()->id)->where('status', 'open'))
            ->with(['template', 'clinicalCase.client:id,name'])->orderByDesc('id')->paginate(20);
        return response()->view('assessments.counselor-index', compact('assessments'))->header('Cache-Control', 'no-store, private');
    }

    public function show(Request $request, AssessmentAssignment $assessment): Response
    {
        $assessment->load(['template', 'clinicalCase.client:id,name']);
        AuditLog::authorizeCase($request->user(), 'view', $assessment->clinicalCase, 'assessment.response_denied', 'assessment_assignment', $assessment->id);
        if ($assessment->status !== 'submitted' || $assessment->consented_at === null || $assessment->withdrawn_at !== null) {
            AuditLog::record($request->user(), 'assessment.response_denied', 'assessment_assignment', $assessment->id);
            abort(404);
        }
        AuditLog::record($request->user(), 'assessment.response_viewed', 'assessment_assignment', $assessment->id);
        return response()->view('assessments.show', compact('assessment'))->header('Cache-Control', 'no-store, private');
    }
}
