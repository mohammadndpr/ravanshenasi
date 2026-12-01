<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Services\JitsiTokenService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppointmentMeetingController extends Controller
{
    public function show(Request $request, Appointment $appointment, JitsiTokenService $tokens): View
    {
        $user = $request->user();
        abort_unless(in_array($user->id, [$appointment->client_id, $appointment->psychologist_id], true), 403);
        abort_unless($appointment->status === 'confirmed', 403);
        abort_unless(now()->between($appointment->starts_at->copy()->subMinutes(15), $appointment->ends_at->copy()->addMinutes(30)), 403);
        abort_if(blank(config('jitsi.app_id')) || blank(config('jitsi.app_secret')), 503, 'تنظیمات جلسهٔ آنلاین هنوز کامل نشده است.');

        $token = $tokens->issue($appointment, $user);
        $domain = config('jitsi.domain');
        $backPath = $user->role === 'psychologist' ? '/psychologist' : '/client';

        return view('appointments.meeting', compact('appointment', 'token', 'domain', 'backPath'));
    }
}
