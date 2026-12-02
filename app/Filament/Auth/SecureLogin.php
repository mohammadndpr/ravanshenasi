<?php

namespace App\Filament\Auth;

use App\Http\Middleware\EnsureMfaVerified;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;

class SecureLogin extends Login
{
    public function authenticate(): ?LoginResponse
    {
        $response = parent::authenticate();
        $user = Filament::auth()->user();
        if ($response) {
            session()->forget('sensitive_reauth');
        }
        if ($response && $user && filled($user->getAppAuthenticationSecret())) {
            session()->put('mfa_verified', EnsureMfaVerified::marker($user));
        }
        return $response;
    }
}
