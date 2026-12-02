<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Services\ReleaseAppointmentHold;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AppointmentHoldController extends Controller
{
    public function release(Request $request, Appointment $appointment, ReleaseAppointmentHold $holds): RedirectResponse
    {
        $released = $holds->release($request->user(), $appointment->id);
        return back()->with('status', $released ? 'رزرو موقت آزاد شد؛ هیچ پرداختی انجام نشده بود.' : 'این رزرو موقت قبلاً آزاد شده است.');
    }
}
