<?php

namespace App\Policies;

use App\Models\ClinicalCase;
use App\Models\User;

class ClinicalCasePolicy
{
    public function view(User $user, ClinicalCase $case): bool
    {
        return (bool) config('app.clinical_case_access_enabled')
            && $user->is_active
            && $user->isPsychologist()
            && $case->psychologist_id === $user->id
            && $case->status === 'open';
    }

    public function update(User $user, ClinicalCase $case): bool
    {
        return $this->view($user, $case);
    }
}
