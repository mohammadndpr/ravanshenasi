<?php

namespace App\Services;

use App\Models\AssessmentAssignment;
use App\Models\ClinicalCase;
use App\Models\User;

class CancelPendingAssessments
{
    /** Called within a transaction while the case is locked. Submitted responses remain retained. */
    public static function forCase(ClinicalCase $case, User $actor): void
    {
        $assignments = AssessmentAssignment::query()->where('clinical_case_id', $case->id)
            ->where('status', 'pending')->lockForUpdate()->get();
        foreach ($assignments as $assignment) {
            $assignment->status = 'case_closed';
            $assignment->save();
            AuditLog::record($actor, 'assessment.case_closed', 'assessment_assignment', $assignment->id);
        }
        if ($assignments->isNotEmpty()) {
            InAppNotifications::send($case->client_id, 'assessment_updated');
        }
    }
}
