<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('psychologist_availabilities', function (Blueprint $table): void {
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Automatic rollback would discard availability validity dates.');
    }
};
