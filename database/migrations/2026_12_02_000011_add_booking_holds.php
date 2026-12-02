<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->string('booking_key', 36)->nullable();
            $table->dateTime('hold_expires_at')->nullable()->index();
            $table->unique(['client_id', 'booking_key']);
        });
        Schema::create('appointment_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('action', 40);
            $table->string('before_status', 30)->nullable();
            $table->string('after_status', 30);
            $table->timestamp('created_at');
            $table->index(['appointment_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_events');
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropUnique(['client_id', 'booking_key']);
            $table->dropIndex(['hold_expires_at']);
            $table->dropColumn(['booking_key', 'hold_expires_at']);
        });
    }
};
