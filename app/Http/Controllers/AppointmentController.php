<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\User;
use App\Services\AppointmentBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(in_array($request->user()->role, ['client', 'psychologist'], true), 403);

        $filters = $request->validate([
            'status' => ['nullable', 'in:pending_payment,confirmed,completed,cancelled,expired'],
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

        abort_unless($psychologist->is_active && $psychologist->isPsychologist(), 404);
        $profile = $psychologist->psychologistProfile()
            ->where('accepting_clients', true)
            ->where('verification_status', 'approved')
            ->firstOrFail();

        $bookingKey = (string) Str::uuid();
        return view('appointments.create', compact('psychologist', 'profile', 'bookingKey'));
    }

    public function store(Request $request, User $psychologist, AppointmentBookingService $booking): RedirectResponse
    {
        abort_unless($request->user()->role === 'client', 403);

        $data = $request->validate([
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now'],
            'booking_key' => ['required', 'uuid'],
        ]);
        $appointment = $booking->hold($request->user(), $psychologist->id, Carbon::createFromFormat('Y-m-d\TH:i', $data['starts_at'])->startOfMinute(), $data['booking_key']);
        $message = $appointment->status === 'pending_payment' && $appointment->hold_expires_at?->isFuture()
            ? 'زمان به‌طور موقت نگه داشته شد؛ پرداخت هنوز در دسترس نیست و این رزرو قطعی نیست.'
            : 'این درخواست قبلاً ثبت شده و ممکن است مهلت رزرو موقت آن پایان یافته باشد.';
        return redirect('/appointments')->with('status', $message);
    }
}
