<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\User;
use App\Services\AppointmentBookingService;
use App\Services\AuditLog;
use App\Support\PersianDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(in_array($request->user()->role, ['client', 'psychologist'], true), 403);

        $filters = $request->validate([
            'status' => ['nullable', 'in:pending_payment,confirmed,completed,cancelled,expired'],
            'session_status' => ['nullable', 'in:not_started,technical_issue,incomplete'],
            'from' => ['nullable', 'string', 'max:20'],
            'until' => ['nullable', 'string', 'max:20'],
            'booked_from' => ['nullable', 'string', 'max:20'],
            'booked_until' => ['nullable', 'string', 'max:20'],
            'cancelled_from' => ['nullable', 'string', 'max:20'],
            'cancelled_until' => ['nullable', 'string', 'max:20'],
            'person' => ['nullable', 'string', 'max:100'],
            'change_type' => ['nullable', 'in:cancel,reschedule'],
            'change_status' => ['nullable', 'in:open,pending,under_review,rejected'],
            'change_reason' => ['nullable', 'in:client_request,schedule_change,illness,technical,other'],
            'needs_note' => ['nullable', 'in:1'],
            'out_of_hours' => ['nullable', 'in:1'],
        ]);
        if (($filters['needs_note'] ?? null) === '1') {
            abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
            abort_unless((bool) config('app.clinical_case_access_enabled'), 423);
        }
        if (($filters['out_of_hours'] ?? null) === '1') {
            abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
        }
        $weekdaySql = match (DB::connection()->getDriverName()) {
            'sqlite' => "CAST(strftime('%w', appointments.starts_at) AS INTEGER)",
            'mysql' => '(DAYOFWEEK(appointments.starts_at) - 1)',
            default => null,
        };
        if (($filters['out_of_hours'] ?? null) === '1' && $weekdaySql === null) {
            abort(501, 'این فیلتر برای پایگاه دادهٔ فعلی پشتیبانی نمی‌شود.');
        }
        $dates = [];
        foreach (['from', 'until', 'booked_from', 'booked_until', 'cancelled_from', 'cancelled_until'] as $key) {
            if (! filled($filters[$key] ?? null)) {
                $dates[$key] = null;
                continue;
            }
            try {
                $dates[$key] = PersianDate::parse($filters[$key]);
            } catch (InvalidArgumentException $exception) {
                throw ValidationException::withMessages([$key => $exception->getMessage()]);
            }
        }
        foreach ([['from', 'until'], ['booked_from', 'booked_until'], ['cancelled_from', 'cancelled_until']] as [$startKey, $endKey]) {
            if ($dates[$startKey] && $dates[$endKey] && $dates[$endKey]->lessThan($dates[$startKey])) {
                throw ValidationException::withMessages([$endKey => 'تاریخ پایان نباید پیش از تاریخ آغاز باشد.']);
            }
        }

        $column = $request->user()->role === 'client' ? 'client_id' : 'psychologist_id';
        $appointments = Appointment::query()
            ->where($column, $request->user()->id)
            ->with(['client', 'psychologist'])
            ->when($request->user()->role === 'psychologist', fn ($query) => $query->with(['changeRequests.events.actor:id,name']))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['session_status'] ?? null, fn ($query, $status) => $query->where('session_status', $status))
            ->when($dates['from'], fn ($query, $date) => $query->where('starts_at', '>=', $date))
            ->when($dates['until'], fn ($query, $date) => $query->where('starts_at', '<', $date->copy()->addDay()))
            ->when($dates['booked_from'], fn ($query, $date) => $query->where('created_at', '>=', $date))
            ->when($dates['booked_until'], fn ($query, $date) => $query->where('created_at', '<', $date->copy()->addDay()))
            ->when($dates['cancelled_from'] || $dates['cancelled_until'], fn ($query) => $query
                ->whereExists(fn ($events) => $events->selectRaw('1')->from('appointment_events')
                    ->whereColumn('appointment_events.appointment_id', 'appointments.id')
                    ->where('appointment_events.after_status', 'cancelled')
                    ->when($dates['cancelled_from'], fn ($q, $date) => $q->where('appointment_events.created_at', '>=', $date))
                    ->when($dates['cancelled_until'], fn ($q, $date) => $q->where('appointment_events.created_at', '<', $date->copy()->addDay()))))
            ->when(filled($filters['person'] ?? null), function ($query) use ($column, $filters): void {
                $relation = $column === 'client_id' ? 'psychologist' : 'client';
                $query->whereHas($relation, fn ($person) => $person->where('name', 'like', '%'.trim($filters['person']).'%'));
            })
            ->when(
                filled($filters['change_type'] ?? null) || filled($filters['change_status'] ?? null) || filled($filters['change_reason'] ?? null),
                fn ($query) => $query->whereHas('changeRequests', fn ($changes) => $changes
                    ->when($filters['change_type'] ?? null, fn ($q, $type) => $q->where('type', $type))
                    ->when($filters['change_status'] ?? null, fn ($q, $status) => $status === 'open' ? $q->whereIn('status', ['pending', 'under_review']) : $q->where('status', $status))
                    ->when($filters['change_reason'] ?? null, fn ($q, $reason) => $q->where('reason', $reason)))
            )
            ->when(($filters['out_of_hours'] ?? null) === '1', fn ($query) => $query
                ->where(fn ($outside) => $outside
                    ->whereRaw('date(appointments.starts_at) <> date(appointments.ends_at)')
                    ->orWhereNotExists(fn ($availability) => $availability->selectRaw('1')->from('psychologist_availabilities')
                        ->whereColumn('psychologist_availabilities.psychologist_id', 'appointments.psychologist_id')
                        ->where('psychologist_availabilities.is_active', true)
                        ->where(fn ($dates) => $dates->whereNull('psychologist_availabilities.valid_from')->orWhereRaw('date(psychologist_availabilities.valid_from) <= date(appointments.starts_at)'))
                        ->where(fn ($dates) => $dates->whereNull('psychologist_availabilities.valid_until')->orWhereRaw('date(psychologist_availabilities.valid_until) >= date(appointments.starts_at)'))
                        ->whereRaw('psychologist_availabilities.weekday = '.$weekdaySql)
                        ->whereRaw('psychologist_availabilities.starts_at <= time(appointments.starts_at)')
                        ->whereRaw('psychologist_availabilities.ends_at >= time(appointments.ends_at)'))))
            ->when(($filters['needs_note'] ?? null) === '1', fn ($query) => $query
                ->whereIn('appointments.status', ['confirmed', 'completed'])
                ->where('appointments.ends_at', '<=', now())
                ->whereExists(fn ($cases) => $cases->selectRaw('1')->from('clinical_cases')
                    ->whereColumn('clinical_cases.client_id', 'appointments.client_id')
                    ->whereColumn('clinical_cases.psychologist_id', 'appointments.psychologist_id')
                    ->where('clinical_cases.status', 'open')
                    ->whereNotExists(fn ($notes) => $notes->selectRaw('1')->from('session_notes')
                        ->whereColumn('session_notes.appointment_id', 'appointments.id')
                        ->whereColumn('session_notes.clinical_case_id', 'clinical_cases.id')
                        ->where('session_notes.status', 'final')
                        ->whereRaw('session_notes.version = (select max(n2.version) from session_notes n2 where n2.appointment_id = appointments.id and n2.clinical_case_id = clinical_cases.id)'))))
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('appointments.index', compact('appointments'));
    }

    public function show(Request $request, Appointment $appointment): Response
    {
        $user = $request->user();
        abort_unless($user->is_active && (($user->role === 'client' && $appointment->client_id === $user->id)
            || ($user->role === 'psychologist' && $appointment->psychologist_id === $user->id)), 404);

        AuditLog::record($user, 'appointment.viewed', 'appointment', $appointment->id);
        $appointment->load(['client:id,name', 'psychologist:id,name', 'changeRequests.events.actor:id,name']);
        $appointmentEvents = DB::table('appointment_events')->where('appointment_id', $appointment->id)
            ->orderByDesc('id')->paginate(25, ['*'], 'events_page')->withQueryString();
        $meetingEvents = DB::table('meeting_events')
            ->where('appointment_id', $appointment->id)->orderBy('id')->get();

        return response()->view('appointments.show', compact('appointment', 'meetingEvents', 'appointmentEvents'))
            ->header('Cache-Control', 'no-store, private');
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
