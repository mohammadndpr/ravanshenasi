<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('psychologist_profiles', function (Blueprint $table): void {
            $table->boolean('accepting_clients')->default(true);
            $table->text('pending_biography')->nullable();
            $table->unsignedInteger('biography_revision')->default(0);
            $table->string('biography_review_status', 20)->nullable();
            $table->timestamp('biography_requested_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('psychologist_profiles', function (Blueprint $table): void {
            $table->dropColumn(['accepting_clients', 'pending_biography', 'biography_revision', 'biography_review_status', 'biography_requested_at']);
        });
    }
};
