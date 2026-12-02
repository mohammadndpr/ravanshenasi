<?php

namespace App\Http\Controllers;

use App\Models\ClinicalCase;
use App\Models\User;
use App\Services\AuditLog;
use App\Support\ClinicalConsentText;
use App\Services\CancelPendingReferrals;
use App\Services\CancelPendingAssessments;
use App\Services\InAppNotifications;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClientClinicalConsentController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->is_active && $request->user()->role === 'client', 403);
        $cases = ClinicalCase::query()->where('client_id', $request->user()->id)
            ->with('psychologist:id,name')->orderByDesc('id')->paginate(20);
        return response()->view('clinical-consents.index', compact('cases'))->header('Cache-Control', 'no-store, private');
    }

    public function history(Request $request, ClinicalCase $case): Response
    {
        abort_unless($request->user()->is_active && $request->user()->role === 'client', 403);
        abort_unless($case->client_id === $request->user()->id, 404);
        $case->load('psychologist:id,name');
        $events = DB::table('clinical_consent_events')->where('clinical_case_id', $case->id)
            ->where('client_id', $request->user()->id)->orderByDesc('id')->paginate(25);
        return response()->view('clinical-consents.history', compact('case', 'events'))->header('Cache-Control', 'no-store, private');
    }

    public function respond(Request $request, ClinicalCase $case): RedirectResponse
    {
        abort_unless($request->user()->is_active && $request->user()->role === 'client', 403);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['accept', 'decline', 'withdraw'])],
            'consent' => ['required_if:decision,accept', 'accepted_if:decision,accept'],
            'version' => ['nullable', 'required_unless:decision,withdraw', Rule::in([ClinicalConsentText::VERSION])],
        ]);
        DB::transaction(function () use ($request, $case, $data): void {
            User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $case = ClinicalCase::query()->lockForUpdate()->findOrFail($case->id);
            abort_unless($case->client_id === $request->user()->id, 404);
            if ($data['decision'] === 'withdraw') {
                abort_unless($case->status === 'open', 409);
                $case->status = 'consent_withdrawn';
                CancelPendingReferrals::forCase($case);
                CancelPendingAssessments::forCase($case, $request->user());
            } else {
                abort_unless($case->status === 'awaiting_consent', 409);
                $case->status = $data['decision'] === 'accept' ? 'open' : 'consent_declined';
            }
            $version = $data['decision'] === 'withdraw'
                ? (DB::table('clinical_consent_events')->where('clinical_case_id', $case->id)->where('decision', 'accept')->orderByDesc('id')->value('version') ?? 'unknown')
                : $data['version'];
            $case->save();
            DB::table('clinical_consent_events')->insert([
                'clinical_case_id' => $case->id, 'client_id' => $request->user()->id,
                'version' => $version, 'decision' => $data['decision'], 'created_at' => now(),
            ]);
            AuditLog::record($request->user(), 'clinical_case.consent_'.$data['decision'], 'clinical_case', $case->id);
            InAppNotifications::send($case->psychologist_id, 'clinical_consent_updated');
        });
        return back()->with('status', 'تصمیم شما ثبت شد.');
    }
}
