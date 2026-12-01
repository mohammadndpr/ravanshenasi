<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\User;
use App\Services\AppointmentBookingService;
use Bavix\Wallet\Exceptions\BalanceIsEmpty;
use Bavix\Wallet\Exceptions\InsufficientFunds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(in_array($request->user()->role, ['client', 'psychologist'], true), 403);

        $column = $request->user()->role === 'client' ? 'client_id' : 'psychologist_id';
        $appointments = Appointment::query()
            ->where($column, $request->user()->id)
            ->with(['client', 'psychologist'])
            ->orderByDesc('starts_at')
            ->paginate(20);

        return view('appointments.index', compact('appointments'));
    }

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

        return redirect('/appointments')->with('status', 'نوبت شما با موفقیت ثبت شد.');
    }
}
