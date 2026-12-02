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

        $filters = $request->validate([
            'status' => ['nullable', 'in:pending_payment,confirmed,completed,cancelled'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $column = $request->user()->role === 'client' ? 'client_id' : 'psychologist_id';
        $appointments = Appointment::query()
            ->where($column, $request->user()->id)
            ->with(['client', 'psychologist'])
            ->when($request->user()->role === 'psychologist', fn ($query) => $query->with(['changeRequests.events.actor:id,name']))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->where('starts_at', '>=', Carbon::parse($date, config('app.timezone'))->startOfDay()))
            ->when($filters['until'] ?? null, fn ($query, $date) => $query->where('starts_at', '<', Carbon::parse($date, config('app.timezone'))->addDay()->startOfDay()))
            ->orderByDesc('starts_at')
            ->paginate(20)
            ->withQueryString();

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
