<?php

namespace App\Services;

use App\Models\User;
use App\Models\ClinicalCase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;

class AuditLog
{
    public static function authorizeCase(User $actor, string $ability, ClinicalCase $case, string $deniedAction, string $resourceType, int $resourceId): void
    {
        $decision = Gate::forUser($actor)->inspect($ability, $case);
        if ($decision->denied()) {
            self::record($actor, $deniedAction, $resourceType, $resourceId);
        }
        $decision->authorize();
    }

    public static function record(User $actor, string $action, string $resourceType, int $resourceId): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $actor->id,
            'action' => $action,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'created_at' => now(),
        ]);
    }
}
