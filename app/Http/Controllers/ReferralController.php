<?php

namespace App\Http\Controllers;

use App\Models\ClinicalCase;
use App\Models\Referral;
use App\Models\User;
use App\Services\AuditLog;
use App\Services\CancelPendingReferrals;
use App\Services\CancelPendingAssessments;
use App\Services\InAppNotifications;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReferralController extends Controller
{
    public function store(Request $request, ClinicalCase $case): RedirectResponse
    {
        AuditLog::authorizeCase($request->user(), 'update', $case, 'referral.create_denied', 'clinical_case', $case->id);
        $data = $request->validate([
            'target_id' => ['required', 'integer'],
            'reason' => ['required', Rule::in(['specialty', 'continuity', 'client_request', 'other'])],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        DB::transaction(function () use ($request, $case, $data): void {
            $case = ClinicalCase::query()->lockForUpdate()->findOrFail($case->id);
            Gate::authorize('update', $case);
            $target = User::query()->whereKey($data['target_id'])->where('role', 'psychologist')->where('is_active', true)
                ->whereHas('psychologistProfile', fn ($query) => $query->where('verification_status', 'approved'))->firstOrFail();
            if ($target->id === $request->user()->id) {
                throw ValidationException::withMessages(['target_id' => 'مشاور مقصد باید شخص دیگری باشد.']);
            }
            if (Referral::query()->where('clinical_case_id', $case->id)->where('target_id', $target->id)->whereIn('status', ['awaiting_consent', 'pending'])->exists()) {
                throw ValidationException::withMessages(['target_id' => 'ارجاع باز برای این مشاور وجود دارد.']);
            }
            $referral = Referral::create($data + ['clinical_case_id' => $case->id, 'client_id' => $case->client_id, 'source_id' => $request->user()->id, 'status' => 'awaiting_consent']);
            AuditLog::record($request->user(), 'referral.requested', 'referral', $referral->id);
            InAppNotifications::send($referral->client_id, 'referral_consent_requested');
        });
        return back()->with('status', 'درخواست ارجاع ثبت شد و ابتدا به تأیید مراجع نیاز دارد.');
    }

    public function clientIndex(Request $request): Response
    {
        abort_unless($request->user()->is_active && $request->user()->role === 'client', 403);
        $referrals = Referral::query()->where('client_id', $request->user()->id)->whereIn('status', ['awaiting_consent', 'pending', 'accepted'])->with(['source', 'target'])->latest()->get();
        foreach ($referrals as $referral) {
            AuditLog::record($request->user(), 'referral.viewed_by_client', 'referral', $referral->id);
        }
        return response()->view('referrals.client', compact('referrals'))->header('Cache-Control', 'no-store, private');
    }

    public function consent(Request $request, Referral $referral): RedirectResponse
    {
        abort_unless($request->user()->is_active && $request->user()->role === 'client', 403);
        $data = $request->validate(['decision' => ['required', Rule::in(['accept', 'decline', 'withdraw'])]]);
        DB::transaction(function () use ($request, $referral, $data): void {
            User::query()->whereKey($referral->client_id)->lockForUpdate()->firstOrFail();
            $referral = Referral::query()->lockForUpdate()->findOrFail($referral->id);
            abort_unless($referral->client_id === $request->user()->id, 404);
            if ($data['decision'] === 'withdraw') {
                abort_unless(in_array($referral->status, ['pending', 'accepted'], true), 409);
                $wasAccepted = $referral->status === 'accepted';
                $referral->status = 'consent_withdrawn';
                $referral->withdrawn_at = now();
            } else {
                abort_unless($referral->status === 'awaiting_consent', 409);
                if ($data['decision'] === 'accept') {
                    $sourceCase = ClinicalCase::query()->lockForUpdate()->findOrFail($referral->clinical_case_id);
                    abort_unless($sourceCase->status === 'open', 409);
                }
                $referral->status = $data['decision'] === 'accept' ? 'pending' : 'consent_declined';
            }
            if ($data['decision'] === 'accept') {
                $referral->consent_version = '1';
                $referral->consented_at = now();
            }
            $referral->save();
            if (($wasAccepted ?? false) && ! Referral::query()->where('client_id', $referral->client_id)
                ->where('target_id', $referral->target_id)->where('status', 'accepted')->exists()) {
                $targetCase = ClinicalCase::query()->where('client_id', $referral->client_id)
                    ->where('psychologist_id', $referral->target_id)->lockForUpdate()->first();
                if ($targetCase && $targetCase->referral_managed && in_array($targetCase->status, ['open', 'awaiting_consent'], true)) {
                    CancelPendingReferrals::forCase($targetCase);
                    CancelPendingAssessments::forCase($targetCase, $request->user());
                    $targetCase->status = 'consent_withdrawn';
                    $targetCase->save();
                    AuditLog::record($request->user(), 'clinical_case.referral_consent_withdrawn', 'clinical_case', $targetCase->id);
                }
            }
            AuditLog::record($request->user(), 'referral.'.$referral->status, 'referral', $referral->id);
            InAppNotifications::send($referral->source_id, 'referral_updated');
            if ($referral->status === 'pending') {
                InAppNotifications::send($referral->target_id, 'referral_received');
            } elseif ($wasAccepted ?? false) {
                InAppNotifications::send($referral->target_id, 'referral_updated');
            }
        });
        return back()->with('status', 'پاسخ شما ثبت شد.');
    }

    public function incoming(Request $request): Response
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
        abort_unless((bool) config('app.clinical_case_access_enabled'), 423);
        $referrals = Referral::query()->where('target_id', $request->user()->id)->where('status', 'pending')
            ->whereHas('clinicalCase', fn ($query) => $query->where('status', 'open'))
            ->with(['source', 'client'])->latest()->get();
        foreach ($referrals as $referral) {
            AuditLog::record($request->user(), 'referral.viewed', 'referral', $referral->id);
        }
        return response()->view('referrals.incoming', compact('referrals'))->header('Cache-Control', 'no-store, private');
    }

    public function respond(Request $request, Referral $referral): RedirectResponse
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
        abort_unless($request->user()->psychologistProfile()->where('verification_status', 'approved')->exists(), 403);
        abort_unless((bool) config('app.clinical_case_access_enabled'), 423);
        $data = $request->validate(['decision' => ['required', Rule::in(['accept', 'decline'])]]);
        DB::transaction(function () use ($request, $referral, $data): void {
            User::query()->whereKey($referral->client_id)->lockForUpdate()->firstOrFail();
            $referral = Referral::query()->lockForUpdate()->findOrFail($referral->id);
            abort_unless($referral->target_id === $request->user()->id, 404);
            abort_unless($referral->status === 'pending' && $referral->consented_at !== null, 409);
            $sourceCase = ClinicalCase::query()->lockForUpdate()->findOrFail($referral->clinical_case_id);
            abort_unless($sourceCase->status === 'open' && $sourceCase->client_id === $referral->client_id && $sourceCase->psychologist_id === $referral->source_id, 409);
            if ($data['decision'] === 'accept') {
                $case = ClinicalCase::query()->firstOrCreate(['client_id' => $referral->client_id, 'psychologist_id' => $referral->target_id], ['status' => 'awaiting_consent']);
                if ($case->wasRecentlyCreated) {
                    $case->referral_managed = true;
                    $case->save();
                    InAppNotifications::send($case->client_id, 'clinical_consent_requested');
                } elseif ($case->referral_managed && $case->status === 'consent_withdrawn') {
                    $case->status = 'awaiting_consent';
                    $case->save();
                    InAppNotifications::send($case->client_id, 'clinical_consent_requested');
                } elseif (! in_array($case->status, ['open', 'awaiting_consent'], true)) {
                    throw ValidationException::withMessages(['decision' => 'پروندهٔ مقصد بسته است؛ برای بررسی با مدیریت تماس بگیرید.']);
                }
            }
            $referral->status = $data['decision'] === 'accept' ? 'accepted' : 'declined';
            $referral->responded_at = now();
            $referral->save();
            AuditLog::record($request->user(), 'referral.'.$referral->status, 'referral', $referral->id);
            InAppNotifications::send($referral->source_id, 'referral_updated');
            InAppNotifications::send($referral->client_id, 'referral_updated');
        });
        return back()->with('status', 'پاسخ ارجاع ثبت شد.');
    }
}
