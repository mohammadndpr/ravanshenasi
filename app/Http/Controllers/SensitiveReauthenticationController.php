<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureSensitiveReauthentication;
use App\Services\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class SensitiveReauthenticationController extends Controller
{
    public function show(Request $request): Response
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
        return response()->view('psychologists.reauthenticate')->header('Cache-Control', 'no-store, private');
    }

    public function confirm(Request $request): RedirectResponse
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
        $data = $request->validate(['password' => ['required', 'string', 'max:255']]);
        $key = 'sensitive-reauth:'.$request->user()->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['password' => 'تعداد تلاش‌ها بیش از حد مجاز است؛ کمی بعد دوباره تلاش کنید.']);
        }
        RateLimiter::hit($key, 60);
        if (! Hash::check($data['password'], $request->user()->getAuthPassword())) {
            AuditLog::record($request->user(), 'sensitive_reauth.failed', 'user', $request->user()->id);
            throw ValidationException::withMessages(['password' => 'رمز عبور صحیح نیست.']);
        }
        RateLimiter::clear($key);
        $request->session()->put('sensitive_reauth', ['at' => now()->timestamp, 'marker' => EnsureSensitiveReauthentication::marker($request->user())]);
        AuditLog::record($request->user(), 'sensitive_reauth.succeeded', 'user', $request->user()->id);
        $returnTo = $request->session()->pull('sensitive_reauth_return', '/psychologist/clients');
        if (! is_string($returnTo) || ! str_starts_with($returnTo, '/psychologist/') || str_starts_with($returnTo, '//')) {
            $returnTo = '/psychologist/clients';
        }
        return redirect($returnTo);
    }
}
