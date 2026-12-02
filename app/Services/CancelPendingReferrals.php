<?php

namespace App\Services;

use App\Models\ClinicalCase;
use App\Models\Referral;

class CancelPendingReferrals
{
    /** Called inside a transaction while the client's user and source case are locked. */
    public static function forCase(ClinicalCase $case): void
    {
        $referrals = Referral::query()->where('clinical_case_id', $case->id)
            ->whereIn('status', ['awaiting_consent', 'pending'])->lockForUpdate()->get();
        foreach ($referrals as $referral) {
            $wasPending = $referral->status === 'pending';
            $referral->status = 'source_closed';
            $referral->save();
            if ($wasPending) {
                InAppNotifications::send($referral->target_id, 'referral_updated');
            }
        }
        if ($referrals->isNotEmpty()) {
            InAppNotifications::send($case->client_id, 'referral_updated');
        }
    }
}
