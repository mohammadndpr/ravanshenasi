<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('assessment_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 150);
            $table->text('purpose');
            $table->json('questions');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('assessment_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_template_id')->constrained()->restrictOnDelete();
            $table->foreignId('clinical_case_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('pending');
            $table->string('consent_version', 20)->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->longText('responses')->nullable();
            $table->timestamps();
            $table->index(['clinical_case_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_assignments');
        Schema::dropIfExists('assessment_templates');
    }
};
