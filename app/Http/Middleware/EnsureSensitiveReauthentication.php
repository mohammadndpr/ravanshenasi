<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

class EnsureSensitiveReauthentication
{
    public static function marker(User $user): string
    {
        return hash_hmac('sha256', $user->id.'|'.$user->getAuthPassword(), config('app.key'));
    }

    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();
        if (! $user || ! $user->isPsychologist()) {
            return $next($request);
        }
        $proof = $request->session()->get('sensitive_reauth');
        $valid = is_array($proof) && is_int($proof['at'] ?? null) && is_string($proof['marker'] ?? null)
            && $proof['at'] <= now()->timestamp && $proof['at'] > now()->timestamp - 900
            && hash_equals(self::marker($user), $proof['marker']);
        if (! $valid) {
            $request->session()->forget('sensitive_reauth');
            // Never replay a POST containing clinical content after reauthentication.
            $returnTo = $request->isMethod('GET') ? $request->getPathInfo() : route('psychologist.clients.index', absolute: false);
            $request->session()->put('sensitive_reauth_return', $returnTo);
            return redirect()->route('psychologist.reauthenticate');
        }
        return $next($request);
    }
}
