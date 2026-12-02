<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('appointment_change_requests', function (Blueprint $table): void {
            $table->dateTime('proposed_starts_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
        });
        Schema::create('appointment_change_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('appointment_change_request_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('before_status', 20)->nullable();
            $table->string('after_status', 20);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_change_events');
        Schema::table('appointment_change_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['proposed_starts_at', 'review_note', 'reviewed_at']);
        });
    }
};
