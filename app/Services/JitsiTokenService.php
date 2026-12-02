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
            'exp' => min($now + 300, $appointment->ends_at->timestamp + 1800),
            'jti' => (string) \Illuminate\Support\Str::uuid(),
            'context' => [
                'user' => [
                    'name' => $user->id === $appointment->psychologist_id ? 'مشاور' : 'مراجع',
                    'moderator' => $user->id === $appointment->psychologist_id,
                ],
            ],
        ], config('jitsi.app_secret'), 'HS256');
    }
}
