<?php

namespace App\Http\Controllers;

use App\Models\PsychologistAvailability;
use App\Models\AvailabilityException;
use App\Models\User;
use App\Services\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PsychologistAvailabilityController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);

        $availabilities = $request->user()->availabilities()->orderBy('weekday')->orderBy('starts_at')->get();

        $exceptions = AvailabilityException::query()->where('psychologist_id', $request->user()->id)->where('ends_at', '>', now())->orderBy('starts_at')->get();

        return view('psychologists.availability', compact('availabilities', 'exceptions'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);

        $data = $request->validate([
            'weekday' => ['required', 'integer', 'between:0,6'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
        ]);

        DB::transaction(function () use ($request, $data): void {
            User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $conflict = $request->user()->availabilities()->where('weekday', $data['weekday'])
                ->where('is_active', true)->where('starts_at', '<', $data['ends_at'])
                ->where('ends_at', '>', $data['starts_at'])->exists();
            if ($conflict) {
                throw ValidationException::withMessages(['starts_at' => 'این بازه با برنامهٔ کاری موجود تداخل دارد.']);
            }
            $availability = $request->user()->availabilities()->create($data + ['is_active' => true]);
            AuditLog::record($request->user(), 'availability.created', 'psychologist_availability', $availability->id);
        });

        return back()->with('status', 'زمان کاری به برنامهٔ هفتگی اضافه شد.');
    }

    public function destroy(Request $request, PsychologistAvailability $availability): RedirectResponse
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
        abort_unless($availability->psychologist_id === $request->user()->id, 404);

        DB::transaction(function () use ($request, $availability): void {
            AuditLog::record($request->user(), 'availability.deleted', 'psychologist_availability', $availability->id);
            $availability->delete();
        });

        return back()->with('status', 'زمان کاری حذف شد.');
    }
}
