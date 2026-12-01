<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('client')->index();
            $table->string('phone', 32)->nullable()->unique();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('specialties', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('psychologist_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('biography')->nullable();
            $table->string('license_number')->nullable();
            $table->string('verification_status')->default('pending')->index();
            $table->unsignedInteger('session_duration_minutes')->default(50);
            $table->unsignedBigInteger('session_price')->default(0);
            $table->string('currency', 8)->default('IRT');
            $table->timestamps();
        });

        Schema::create('psychologist_specialty', function (Blueprint $table): void {
            $table->foreignId('psychologist_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('specialty_id')->constrained()->cascadeOnDelete();
            $table->primary(['psychologist_profile_id', 'specialty_id']);
        });

        Schema::create('appointments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('psychologist_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at');
            $table->string('status')->default('pending_payment')->index();
            $table->unsignedBigInteger('price');
            $table->string('currency', 8)->default('IRT');
            $table->string('jitsi_room')->nullable()->unique();
            $table->timestamps();
            $table->index(['psychologist_id', 'starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('psychologist_specialty');
        Schema::dropIfExists('psychologist_profiles');
        Schema::dropIfExists('specialties');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['phone']);
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'phone', 'is_active']);
        });
    }
};
