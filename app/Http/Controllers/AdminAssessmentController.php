<?php

namespace App\Http\Controllers;

use App\Models\AssessmentAssignment;
use App\Models\AssessmentTemplate;
use App\Models\ClinicalCase;
use App\Services\AuditLog;
use App\Services\InAppNotifications;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminAssessmentController extends Controller
{
    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()->is_active && $request->user()->isAdministrator(), 403);
    }

    public function index(Request $request): Response
    {
        $this->authorizeAdmin($request);
        $templates = AssessmentTemplate::query()->latest('id')->get();
        $cases = config('app.clinical_case_access_enabled')
            ? ClinicalCase::query()->where('status', 'open')->with('client:id,name')->orderByDesc('id')->get()
            : collect();
        return response()->view('admin.assessments', compact('templates', 'cases'))->header('Cache-Control', 'no-store, private');
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate(['title' => ['required', 'string', 'max:150'], 'purpose' => ['required', 'string', 'max:1000'], 'questions' => ['required', 'string', 'max:4000']]);
        $questions = array_values(array_filter(array_map('trim', preg_split('/\R/u', $data['questions'])), fn ($line) => $line !== ''));
        if (count($questions) < 1 || count($questions) > 10 || collect($questions)->contains(fn ($question) => mb_strlen($question) > 300)) {
            throw ValidationException::withMessages(['questions' => 'بین یک تا ده سؤال وارد کنید؛ هر سؤال حداکثر ۳۰۰ نویسه باشد.']);
        }
        DB::transaction(function () use ($request, $data, $questions): void {
            $template = AssessmentTemplate::create(['title' => $data['title'], 'purpose' => $data['purpose'], 'questions' => $questions, 'created_by' => $request->user()->id]);
            AuditLog::record($request->user(), 'assessment.template_created', 'assessment_template', $template->id);
        });
        return back()->with('status', 'فرم ثبت شد. برای تغییر، نسخهٔ تازه بسازید.');
    }

    public function assign(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);
        abort_unless((bool) config('app.clinical_case_access_enabled'), 423);
        $data = $request->validate(['clinical_case_id' => ['required', 'integer'], 'assessment_template_id' => ['required', 'integer']]);
        DB::transaction(function () use ($request, $data): void {
            $case = ClinicalCase::query()->lockForUpdate()->findOrFail($data['clinical_case_id']);
            abort_unless($case->status === 'open', 409);
            AssessmentTemplate::query()->findOrFail($data['assessment_template_id']);
            if (AssessmentAssignment::query()->where('clinical_case_id', $case->id)->where('assessment_template_id', $data['assessment_template_id'])->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['assessment_template_id' => 'این فرم هم‌اکنون در انتظار پاسخ مراجع است.']);
            }
            $assignment = AssessmentAssignment::create($data + ['assigned_by' => $request->user()->id, 'status' => 'pending']);
            AuditLog::record($request->user(), 'assessment.assigned', 'assessment_assignment', $assignment->id);
            InAppNotifications::send($case->client_id, 'assessment_requested');
        });
        return back()->with('status', 'فرم برای تصمیم مراجع ارسال شد.');
    }
}
