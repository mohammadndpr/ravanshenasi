<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\MeetingConsent;
use App\Services\AuditLog;
use App\Services\InAppNotifications;
use App\Services\JitsiTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AppointmentMeetingController extends Controller
{
    private function authorizeParticipant(Request $request, Appointment $appointment): void
    {
        $user = $request->user();
        abort_unless($user->is_active && (($user->role === 'client' && $user->id === $appointment->client_id)
            || ($user->role === 'psychologist' && $user->id === $appointment->psychologist_id)), 403);
        abort_unless($appointment->status === 'confirmed', 403);
    }

    private function hasConsent(Appointment $appointment, int $userId): bool
    {
        $consent = MeetingConsent::query()->where('appointment_id', $appointment->id)->where('user_id', $userId)->latest('id')->first();
        return $consent && $consent->version === '1' && $consent->decision === 'accept';
    }

    public function show(Request $request, Appointment $appointment): Response
    {
        $this->authorizeParticipant($request, $appointment);
        $mine = $this->hasConsent($appointment, $request->user()->id);
        $both = $this->hasConsent($appointment, $appointment->client_id) && $this->hasConsent($appointment, $appointment->psychologist_id);
        $inWindow = now()->between($appointment->starts_at->copy()->subMinutes(15), $appointment->ends_at->copy()->addMinutes(30));
        return response()->view('appointments.meeting-preflight', compact('appointment', 'mine', 'both', 'inWindow'))->header('Cache-Control', 'no-store, private');
    }

    public function consent(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorizeParticipant($request, $appointment);
        $data = $request->validate(['decision' => ['required', Rule::in(['accept', 'withdraw'])]]);
        DB::transaction(function () use ($request, $appointment, $data): void {
            $appointment = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            $this->authorizeParticipant($request, $appointment);
            $existing = $this->hasConsent($appointment, $request->user()->id);
            if (($data['decision'] === 'accept') === $existing) {
                return;
            }
            $consent = MeetingConsent::create(['appointment_id' => $appointment->id, 'user_id' => $request->user()->id, 'version' => '1', 'decision' => $data['decision']]);
            AuditLog::record($request->user(), 'meeting.consent_'.$data['decision'], 'meeting_consent', $consent->id);
        });
        return back()->with('status', 'پاسخ شما ثبت شد.');
    }

    public function join(Request $request, Appointment $appointment, JitsiTokenService $tokens): Response
    {
        $this->authorizeParticipant($request, $appointment);
        abort_unless(now()->between($appointment->starts_at->copy()->subMinutes(15), $appointment->ends_at->copy()->addMinutes(30)), 403);
        abort_unless($this->hasConsent($appointment, $appointment->client_id) && $this->hasConsent($appointment, $appointment->psychologist_id), 403);
        $domain = config('jitsi.domain');
        abort_unless(config('jitsi.trusted_deployment') && filled(config('jitsi.app_id')) && is_string(config('jitsi.app_secret')) && strlen(config('jitsi.app_secret')) >= 32
            && is_string($domain) && preg_match('/^(?=.{1,253}$)(?:[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?\.)+[a-zA-Z]{2,63}$/D', $domain)
            && is_string($appointment->jitsi_room) && preg_match('/^[A-Za-z0-9_-]{20,128}$/D', $appointment->jitsi_room), 503, 'سرویس امن جلسه هنوز پیکربندی نشده است.');
        $token = DB::transaction(function () use ($request, $appointment, $tokens): string {
            $appointment = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            $this->authorizeParticipant($request, $appointment);
            abort_unless(now()->between($appointment->starts_at->copy()->subMinutes(15), $appointment->ends_at->copy()->addMinutes(30)), 403);
            abort_unless($this->hasConsent($appointment, $appointment->client_id) && $this->hasConsent($appointment, $appointment->psychologist_id), 403);
            AuditLog::record($request->user(), 'meeting.token_issued', 'appointment', $appointment->id);
            return $tokens->issue($appointment, $request->user());
        });
        $backPath = $request->user()->role === 'psychologist' ? '/psychologist' : '/client';
        return response()->view('appointments.meeting', compact('appointment', 'token', 'domain', 'backPath'))
            ->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer')
            ->header('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; frame-src https://{$domain}; frame-ancestors 'self'; base-uri 'none'; form-action 'self'");
    }

    public function report(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorizeParticipant($request, $appointment);
        abort_unless($request->user()->id === $appointment->psychologist_id && now()->greaterThanOrEqualTo($appointment->starts_at), 403);
        $data = $request->validate(['session_status' => ['required', Rule::in(['technical_issue', 'incomplete'])]]);
        DB::transaction(function () use ($request, $appointment, $data): void {
            $appointment = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            $this->authorizeParticipant($request, $appointment);
            abort_unless($request->user()->id === $appointment->psychologist_id && now()->greaterThanOrEqualTo($appointment->starts_at), 403);
            if ($appointment->session_status === $data['session_status']) {
                return;
            }
            abort_unless(in_array($appointment->session_status, ['not_started', 'technical_issue', 'incomplete'], true), 409);
            DB::table('meeting_events')->insert(['appointment_id' => $appointment->id, 'actor_id' => $request->user()->id, 'before_status' => $appointment->session_status, 'after_status' => $data['session_status'], 'created_at' => now()]);
            $appointment->session_status = $data['session_status'];
            $appointment->save();
            AuditLog::record($request->user(), 'meeting.issue_reported', 'appointment', $appointment->id);
            InAppNotifications::send($appointment->client_id, 'meeting_updated');
        });
        return back()->with('status', 'گزارش جلسه ثبت شد؛ این گزارش اثبات حضور یا تکمیل جلسه نیست.');
    }
}
