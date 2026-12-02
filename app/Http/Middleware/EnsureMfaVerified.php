<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureMfaVerified
{
    public static function marker(User $user): string
    {
        return hash_hmac('sha256', $user->id.'|'.$user->getAppAuthenticationSecret(), config('app.key'));
    }

    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }
        if (! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('/client/login');
        }
        if (! in_array($user->role, ['admin', 'psychologist'], true)) {
            return $next($request);
        }
        $panel = $user->role === 'admin' ? 'admin' : 'psychologist';
        if (Auth::guard('web')->viaRemember()) {
            return $this->logout($request, $panel);
        }
        if (blank($user->getAppAuthenticationSecret())) {
            if ($request->routeIs("filament.{$panel}.auth.multi-factor-authentication.set-up-required", "filament.{$panel}.auth.logout")) {
                return $next($request);
            }
            return redirect()->route("filament.{$panel}.auth.multi-factor-authentication.set-up-required");
        }
        $marker = $request->session()->get('mfa_verified');
        if (! is_string($marker) || ! hash_equals(self::marker($user), $marker)) {
            return $this->logout($request, $panel);
        }
        return $next($request);
    }

    private function logout(Request $request, string $panel): mixed
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route("filament.{$panel}.auth.login");
    }
}
