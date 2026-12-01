<?php

namespace App\Http\Controllers;

use App\Models\PsychologistProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminPsychologistReviewController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->role === 'admin', 403);

        $applications = PsychologistProfile::query()
            ->where('verification_status', 'pending')
            ->with(['user', 'specialties'])
            ->latest()
            ->paginate(20);

        return view('admin.psychologist-applications', compact('applications'));
    }

    public function update(Request $request, PsychologistProfile $profile): RedirectResponse
    {
        abort_unless($request->user()->role === 'admin', 403);
        abort_unless($profile->verification_status === 'pending', 404);

        $data = $request->validate([
            'verification_status' => ['required', 'in:approved,rejected'],
        ]);

        $profile->update(['verification_status' => $data['verification_status']]);

        return back()->with('status', 'وضعیت درخواست روان‌شناس به‌روزرسانی شد.');
    }
}
