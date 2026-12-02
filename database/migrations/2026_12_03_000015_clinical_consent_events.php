<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('clinical_consent_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinical_case_id')->constrained()->restrictOnDelete();
            $table->foreignId('client_id')->constrained('users')->restrictOnDelete();
            $table->string('version', 20);
            $table->string('decision', 20);
            $table->timestamp('created_at');
            $table->index(['clinical_case_id', 'created_at']);
        });
        // Legacy cases have no evidence of consent. Preserve the records and require a fresh decision.
        DB::table('clinical_cases')->where('status', 'open')->update(['status' => 'awaiting_consent']);
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_consent_events');
        // Consent state cannot be restored safely by guessing prior authorization.
    }
};
