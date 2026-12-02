<?php

namespace Tests;

use App\Http\Middleware\EnsureMfaVerified;
use App\Http\Middleware\EnsureSensitiveReauthentication;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function actingAs(Authenticatable $user, $guard = null): static
    {
        parent::actingAs($user, $guard);
        if ($user instanceof User && in_array($user->role, ['psychologist', 'admin'], true)) {
            if (! $user->getAppAuthenticationSecret()) {
                $user->saveAppAuthenticationSecret('TESTSECRET234567');
            }
            $this->withSession(['mfa_verified' => EnsureMfaVerified::marker($user), 'sensitive_reauth' => ['at' => now()->timestamp, 'marker' => EnsureSensitiveReauthentication::marker($user)]]);
        }
        return $this;
    }

    protected function actingWithoutMfa(Authenticatable $user): static
    {
        parent::actingAs($user);
        return $this;
    }
}
