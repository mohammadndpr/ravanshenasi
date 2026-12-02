<?php

namespace App\Http\Controllers;

use App\Models\PsychologistProfile;
use App\Models\User;
use App\Services\AuditLog;
use App\Services\InAppNotifications;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminBiographyReviewController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->is_active && $request->user()->isAdministrator(), 403);
        $profiles = PsychologistProfile::query()->whereNotNull('pending_biography')->with('user:id,name')->orderBy('biography_requested_at')->paginate(20);
        return response()->view('admin.biography-reviews', compact('profiles'))->header('Cache-Control', 'no-store, private');
    }

    public function review(Request $request, PsychologistProfile $profile): RedirectResponse
    {
        abort_unless($request->user()->is_active && $request->user()->isAdministrator(), 403);
        $data = $request->validate(['decision' => ['required', Rule::in(['approve', 'reject'])], 'revision' => ['required', 'integer', 'min:1']]);
        DB::transaction(function () use ($request, $profile, $data): void {
            User::query()->lockForUpdate()->findOrFail($profile->user_id);
            $profile = PsychologistProfile::query()->lockForUpdate()->findOrFail($profile->id);
            abort_unless($profile->pending_biography !== null && $profile->biography_revision === (int) $data['revision'], 409);
            if ($data['decision'] === 'approve') {
                $profile->biography = $profile->pending_biography;
            }
            $profile->biography_review_status = $data['decision'] === 'approve' ? 'approved' : 'rejected';
            $profile->pending_biography = null;
            $profile->biography_requested_at = null;
            $profile->save();
            AuditLog::record($request->user(), 'profile.biography_'.$data['decision'], 'psychologist_profile', $profile->id);
            InAppNotifications::send($profile->user_id, 'profile_review_updated');
        });
        return back()->with('status', 'نتیجهٔ بررسی ثبت شد.');
    }
}
