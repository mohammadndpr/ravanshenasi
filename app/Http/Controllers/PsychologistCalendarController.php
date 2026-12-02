<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Support\PersianDate;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class PsychologistCalendarController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
        $filters = $request->validate([
            'date' => ['nullable', 'string', 'max:20'],
            'view' => ['nullable', Rule::in(['day', 'week', 'month'])],
            'status' => ['nullable', Rule::in(['pending_payment', 'confirmed', 'completed', 'cancelled', 'expired'])],
        ]);
        try {
            $selected = isset($filters['date']) ? PersianDate::parse($filters['date']) : now()->startOfDay();
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['date' => $exception->getMessage()]);
        }
        $view = $filters['view'] ?? 'day';
        $start = match ($view) {
            'week' => $selected->copy()->subDays(($selected->dayOfWeek + 1) % 7),
            'month' => PersianDate::monthStart($selected),
            default => $selected->copy(),
        };
        $end = match ($view) {
            'week' => $start->copy()->addWeek(),
            'month' => PersianDate::nextMonthStart($start),
            default => $start->copy()->addDay(),
        };
        $previous = match ($view) {
            'week' => $start->copy()->subWeek(),
            'month' => PersianDate::monthStart($start->copy()->subDay()),
            default => $start->copy()->subDay(),
        };
        $pickerMonth = PersianDate::monthStart($selected);
        $pickerNext = PersianDate::nextMonthStart($pickerMonth);
        $pickerPrevious = PersianDate::monthStart($pickerMonth->copy()->subDay());
        $gridStart = $pickerMonth->copy()->subDays(($pickerMonth->dayOfWeek + 1) % 7);
        $gridEnd = $pickerNext->copy()->addDays((7 - (($pickerNext->dayOfWeek + 1) % 7)) % 7);
        $pickerWeeks = [];
        for ($date = $gridStart->copy(); $date->lessThan($gridEnd); $date->addDay()) {
            $week = intdiv($gridStart->diffInDays($date), 7);
            $pickerWeeks[$week][] = $date->copy();
        }
        $appointments = Appointment::query()->where('psychologist_id', $request->user()->id)
            ->where('starts_at', '<', $end)->where('ends_at', '>', $start)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->with('client:id,name')->orderBy('starts_at')->orderBy('id')->paginate(50)->withQueryString();
        return response()->view('psychologists.calendar', compact('appointments', 'selected', 'view', 'start', 'end', 'previous', 'filters', 'pickerMonth', 'pickerNext', 'pickerPrevious', 'pickerWeeks'))
            ->header('Cache-Control', 'no-store, private');
    }
}
