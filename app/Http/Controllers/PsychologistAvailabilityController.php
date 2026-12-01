<?php

namespace App\Http\Controllers;

use App\Models\PsychologistAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PsychologistAvailabilityController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->role === 'psychologist', 403);

        $availabilities = $request->user()->availabilities()->orderBy('weekday')->orderBy('starts_at')->get();

        return view('psychologists.availability', compact('availabilities'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'psychologist', 403);

        $data = $request->validate([
            'weekday' => ['required', 'integer', 'between:0,6'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
        ]);

        $request->user()->availabilities()->create($data + ['is_active' => true]);

        return back()->with('status', 'زمان کاری به برنامهٔ هفتگی اضافه شد.');
    }

    public function destroy(Request $request, PsychologistAvailability $availability): RedirectResponse
    {
        abort_unless($request->user()->role === 'psychologist', 403);
        abort_unless($availability->psychologist_id === $request->user()->id, 404);

        $availability->delete();

        return back()->with('status', 'زمان کاری حذف شد.');
    }
}
