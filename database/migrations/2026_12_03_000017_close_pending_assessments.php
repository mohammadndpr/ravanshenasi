<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('assessment_assignments')->where('status', 'pending')
            ->whereIn('clinical_case_id', DB::table('clinical_cases')->select('id')->where('status', '!=', 'open'))
            ->update(['status' => 'case_closed']);
    }

    public function down(): void
    {
        throw new RuntimeException('Pending assessment requests cannot be restored automatically after the case closed.');
    }
};
