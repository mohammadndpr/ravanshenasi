<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureNoteFilterReauthentication
{
    public function handle(Request $request, Closure $next): mixed
    {
        if ($request->query('needs_note') === '1' && $request->user()?->isPsychologist()) {
            return app(EnsureSensitiveReauthentication::class)->handle($request, $next);
        }

        return $next($request);
    }
}
