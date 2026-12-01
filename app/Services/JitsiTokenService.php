<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\User;
use Firebase\JWT\JWT;

class JitsiTokenService
{
    public function issue(Appointment $appointment, User $user): string
    {
        $now = time();

        return JWT::encode([
            'aud' => 'jitsi',
            'iss' => config('jitsi.app_id'),
            'sub' => config('jitsi.domain'),
            'room' => $appointment->jitsi_room,
            'nbf' => $now - 10,
            'exp' => $appointment->ends_at->timestamp + 1800,
            'context' => [
                'user' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'moderator' => $user->role === 'psychologist',
                ],
            ],
        ], config('jitsi.app_secret'), 'HS256');
    }
}
