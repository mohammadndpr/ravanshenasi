<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLog;
use App\Services\InAppNotifications;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PsychologistProfileController extends Controller
{
    private function authorizePsychologist(Request $request): void
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
    }

    public function show(Request $request): Response
    {
        $this->authorizePsychologist($request);
        $profile = $request->user()->psychologistProfile()->firstOrFail();
        return response()->view('psychologists.profile', compact('profile'))->header('Cache-Control', 'no-store, private');
    }

    public function accepting(Request $request): RedirectResponse
    {
        $this->authorizePsychologist($request);
        $data = $request->validate(['accepting_clients' => ['required', 'boolean']]);
        DB::transaction(function () use ($request, $data): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $profile = $user->psychologistProfile()->lockForUpdate()->firstOrFail();
            $accepting = (bool) $data['accepting_clients'];
            if ($profile->accepting_clients === $accepting) {
                return;
            }
            $profile->accepting_clients = $accepting;
            $profile->save();
            AuditLog::record($user, $accepting ? 'profile.accepting_enabled' : 'profile.accepting_paused', 'psychologist_profile', $profile->id);
        });
        return back()->with('status', 'وضعیت پذیرش ذخیره شد؛ نوبت‌های موجود تغییری نکردند.');
    }

    public function sessionGap(Request $request): RedirectResponse
    {
        $this->authorizePsychologist($request);
        $data = $request->validate(['session_gap_minutes' => ['required', 'integer', 'min:0', 'max:120']]);
        DB::transaction(function () use ($request, $data): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $profile = $user->psychologistProfile()->lockForUpdate()->firstOrFail();
            if ((int) $profile->session_gap_minutes !== (int) $data['session_gap_minutes']) {
                $profile->session_gap_minutes = (int) $data['session_gap_minutes'];
                $profile->save();
                AuditLog::record($user, 'profile.session_gap_updated', 'psychologist_profile', $profile->id);
            }
        });
        return back()->with('status', 'فاصلهٔ جلسات برای رزروهای جدید ذخیره شد؛ نوبت‌های موجود تغییر نکردند.');
    }

    public function requestBiography(Request $request): RedirectResponse
    {
        $this->authorizePsychologist($request);
        $data = $request->validate(['biography' => ['required', 'string', 'min:80', 'max:5000']]);
        DB::transaction(function () use ($request, $data): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $profile = $user->psychologistProfile()->lockForUpdate()->firstOrFail();
            if ($profile->pending_biography === $data['biography']) {
                return;
            }
            $profile->pending_biography = $data['biography'];
            $profile->biography_revision++;
            $profile->biography_review_status = 'pending';
            $profile->biography_requested_at = now();
            $profile->save();
            AuditLog::record($user, 'profile.biography_requested', 'psychologist_profile', $profile->id);
            User::query()->where('role', 'admin')->where('is_active', true)->eachById(fn (User $admin) => InAppNotifications::send($admin->id, 'profile_review_requested'));
        });
        return back()->with('status', 'متن برای بررسی مدیر ارسال شد و تا تأیید منتشر نمی‌شود.');
    }
}
