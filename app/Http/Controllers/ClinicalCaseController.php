<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicalCase;
use App\Models\SessionNote;
use App\Models\User;
use App\Services\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Response;

class ClinicalCaseController extends Controller
{
    public function show(Request $request, ClinicalCase $case): Response
    {
        AuditLog::authorizeCase($request->user(), 'view', $case, 'clinical_case.view_denied', 'clinical_case', $case->id);
        AuditLog::record($request->user(), 'clinical_case.viewed', 'clinical_case', $case->id);
        $case->load(['client', 'notes.appointment']);
        foreach ($case->notes as $note) {
            AuditLog::record($request->user(), 'session_note.viewed', 'session_note', $note->id);
        }
        $appointments = Appointment::query()->where('psychologist_id', $request->user()->id)
            ->where('client_id', $case->client_id)->whereIn('status', ['confirmed', 'completed'])
            ->orderByDesc('starts_at')->get();
        $referralTargets = User::query()->where('role', 'psychologist')->where('is_active', true)->whereKeyNot($request->user()->id)
            ->whereHas('psychologistProfile', fn ($query) => $query->where('verification_status', 'approved'))->orderBy('name')->get();
        return response()->view('psychologists.case', compact('case', 'appointments', 'referralTargets'))->header('Cache-Control', 'no-store, private');
    }

    public function storeNote(Request $request, ClinicalCase $case): RedirectResponse
    {
        AuditLog::authorizeCase($request->user(), 'update', $case, 'clinical_case.update_denied', 'clinical_case', $case->id);
        $data = $request->validate([
            'appointment_id' => ['required', 'integer'],
            'focus' => ['nullable', 'string', 'max:5000'],
            'observations' => ['nullable', 'string', 'max:10000'],
            'intervention' => ['nullable', 'string', 'max:10000'],
            'progress' => ['nullable', 'string', 'max:10000'],
            'plan' => ['nullable', 'string', 'max:10000'],
            'follow_up' => ['nullable', 'string', 'max:5000'],
            'urgent_follow_up' => ['nullable', 'boolean'],
            'action' => ['required', Rule::in(['draft', 'finalize'])],
            'correction_reason' => ['nullable', 'string', 'max:1000'],
        ]);
        DB::transaction(function () use ($request, $case, $data): void {
            // Serialize revisions for a given appointment; never overwrite a final note.
            $appointment = Appointment::query()->lockForUpdate()->whereKey($data['appointment_id'])
                ->where('psychologist_id', $request->user()->id)->where('client_id', $case->client_id)
                ->whereIn('status', ['confirmed', 'completed'])->firstOrFail();
            $lockedCase = ClinicalCase::query()->lockForUpdate()->findOrFail($case->id);
            Gate::authorize('update', $lockedCase);
            $latest = SessionNote::query()->where('appointment_id', $appointment->id)->orderByDesc('version')->first();
            if ($latest && $latest->clinical_case_id !== $lockedCase->id) {
                abort(404);
            }
            $correction = $latest && $latest->status === 'final';
            if ($correction && blank($data['correction_reason'] ?? null)) {
                throw ValidationException::withMessages(['correction_reason' => 'برای اصلاح یادداشت نهایی، علت اصلاح را وارد کنید.']);
            }
            $content = collect($data)->only(['focus', 'observations', 'intervention', 'progress', 'plan', 'follow_up', 'urgent_follow_up'])->all();
            if ($latest && $latest->status === 'draft') {
                $note = $latest;
            } else {
                $note = new SessionNote(['clinical_case_id' => $lockedCase->id, 'appointment_id' => $appointment->id, 'author_id' => $request->user()->id, 'version' => $latest ? $latest->version + 1 : 1, 'correction_reason' => $correction ? $data['correction_reason'] : null]);
            }
            $note->content = $content;
            if ($data['action'] === 'finalize') {
                $note->status = 'final';
                $note->finalized_at = now();
            } else {
                $note->status = 'draft';
            }
            $note->save();
            AuditLog::record($request->user(), $note->status === 'final' ? 'session_note.finalized' : 'session_note.saved', 'session_note', $note->id);
        });
        return back()->with('status', 'یادداشت ذخیره شد.');
    }
}
