<?php

namespace App\Http\Controllers;

use App\Models\UserNotification;
use App\Services\InAppNotifications;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UserNotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $notifications = UserNotification::query()->where('user_id', $request->user()->id)->orderByDesc('id')->paginate(30);
        $messages = InAppNotifications::MESSAGES;
        return response()->view('notifications.index', compact('notifications', 'messages'))->header('Cache-Control', 'no-store, private');
    }

    public function read(Request $request, UserNotification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }
        return back()->with('status', 'اعلان خوانده شد.');
    }
}
