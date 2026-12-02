<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Existing referral-created cases may have been opened with referral consent alone.
        // Require an explicit case consent without deleting any retained records.
        DB::table('clinical_cases')->where('referral_managed', true)->where('status', 'open')
            ->update(['status' => 'awaiting_consent']);
        $closed = DB::table('clinical_cases')->select('id')->where('status', '!=', 'open');
        DB::table('referrals')->whereIn('status', ['awaiting_consent', 'pending'])
            ->whereIn('clinical_case_id', $closed)->update(['status' => 'source_closed']);
        $closedCases = DB::table('clinical_cases')->select('id')->where('status', '!=', 'open');
        DB::table('assessment_assignments')->where('status', 'pending')
            ->whereIn('clinical_case_id', $closedCases)->update(['status' => 'case_closed']);
    }

    public function down(): void
    {
        throw new RuntimeException('Prior clinical authorization cannot be restored automatically without consent.');
    }
};
