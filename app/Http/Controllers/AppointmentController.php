<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AppointmentBookingService;
use Bavix\Wallet\Exceptions\BalanceIsEmpty;\nuse Bavix\Wallet\Exceptions\InsufficientFunds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function create(Request $request, User $psychologist): View
    {
        abort_unless($request->user()->role === 'client', 403);

        $profile = $psychologist->psychologistProfile()
            ->where('verification_status', 'approved')
            ->firstOrFail();

        return view('appointments.create', compact('psychologist', 'profile'));
    }

    public function store(Request $request, User $psychologist, AppointmentBookingService $booking): RedirectResponse
    {
        abort_unless($request->user()->role === 'client', 403);

        $data = $request->validate([
            'starts_at' => ['required', 'date', 'after:now'],
        ]);

        try {
            $booking->book(
                $request->user(),
                $psychologist->id,
                Carbon::parse($data['starts_at']),
            );
        } catch (BalanceIsEmpty|InsufficientFunds) {
            return back()->withInput()->withErrors([
                'starts_at' => 'موجودی کیف پول برای پرداخت این جلسه کافی نیست.',
            ]);
        }

        return redirect('/client')->with('status', 'نوبت شما با موفقیت ثبت شد.');
    }
}
