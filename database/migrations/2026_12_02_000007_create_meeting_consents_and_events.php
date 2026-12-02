<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->string('session_status', 30)->default('not_started');
        });
        Schema::create('meeting_consents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('version', 20);
            $table->string('decision', 20);
            $table->timestamps();
            $table->index(['appointment_id', 'user_id', 'id']);
        });
        Schema::create('meeting_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('before_status', 30);
            $table->string('after_status', 30);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meeting_events');
        Schema::dropIfExists('meeting_consents');
        Schema::table('appointments', fn (Blueprint $table) => $table->dropColumn('session_status'));
    }
};
