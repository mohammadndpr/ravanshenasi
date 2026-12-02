<?php

namespace App\Http\Controllers;

use App\Models\NotificationPreference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class NotificationPreferenceController extends Controller
{
    public function show(Request $request): Response
    {
        $preference = NotificationPreference::query()->where('user_id', $request->user()->id)->first();
        return response()->view('notifications.preferences', compact('preference'))->header('Cache-Control', 'no-store, private');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reminders_enabled' => ['nullable', 'boolean'],
            'quiet_start' => ['nullable', 'required_with:quiet_end', 'date_format:H:i'],
            'quiet_end' => ['nullable', 'required_with:quiet_start', 'date_format:H:i'],
        ]);
        if (filled($data['quiet_start'] ?? null) && $data['quiet_start'] === ($data['quiet_end'] ?? null)) {
            throw ValidationException::withMessages(['quiet_end' => 'زمان شروع و پایان سکوت باید متفاوت باشند.']);
        }
        NotificationPreference::query()->updateOrCreate(['user_id' => $request->user()->id], [
            'reminders_enabled' => $request->boolean('reminders_enabled'),
            'quiet_start' => $data['quiet_start'] ?? null,
            'quiet_end' => $data['quiet_end'] ?? null,
        ]);
        return back()->with('status', 'تنظیمات اعلان ذخیره شد.');
    }
}
