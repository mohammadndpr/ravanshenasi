<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('clinical_cases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('psychologist_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('open');
            $table->timestamps();
            $table->unique(['client_id', 'psychologist_id']);
        });
        Schema::create('session_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinical_case_id')->constrained()->restrictOnDelete();
            $table->foreignId('appointment_id')->constrained()->restrictOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 20)->default('draft');
            $table->longText('content');
            $table->text('correction_reason')->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
            $table->unique(['appointment_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_notes');
        Schema::dropIfExists('clinical_cases');
    }
};
