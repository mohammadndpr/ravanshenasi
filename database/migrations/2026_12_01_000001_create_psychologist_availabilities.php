<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('psychologist_availabilities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('psychologist_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['psychologist_id', 'weekday', 'is_active'], 'psych_availability_day_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('psychologist_availabilities');
    }
};
