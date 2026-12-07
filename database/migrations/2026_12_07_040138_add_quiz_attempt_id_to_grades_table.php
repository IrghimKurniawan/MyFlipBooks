<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('grades', function (Blueprint $table) {

            $table->foreignId('quiz_attempt_id')
                ->nullable()
                ->unique()
                ->constrained('quiz_attempts')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {

            $table->dropForeign(['quiz_attempt_id']);

            $table->dropUnique(['quiz_attempt_id']);

            $table->dropColumn('quiz_attempt_id');
        });
    }
};