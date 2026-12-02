<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Old pending referrals cannot outlive a closed or consent-pending source case.
        DB::table('referrals')->whereIn('status', ['awaiting_consent', 'pending'])
            ->whereIn('clinical_case_id', DB::table('clinical_cases')->select('id')->where('status', '!=', 'open'))
            ->update(['status' => 'source_closed']);
    }

    public function down(): void
    {
        throw new RuntimeException('Pending referral consent cannot be restored automatically after its source case was closed.');
    }
};
