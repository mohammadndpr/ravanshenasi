<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('psychologist_profiles', function (Blueprint $table): void {
            $table->unsignedSmallInteger('session_gap_minutes')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('psychologist_profiles', function (Blueprint $table): void {
            $table->dropColumn('session_gap_minutes');
        });
    }
};
