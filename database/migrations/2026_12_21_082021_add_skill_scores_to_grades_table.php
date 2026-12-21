<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->decimal('score_listening', 5, 2)->nullable();
            $table->decimal('score_reading', 5, 2)->nullable();
            $table->decimal('score_writing', 5, 2)->nullable();
            $table->decimal('score_speaking', 5, 2)->nullable();
            $table->date('evaluation_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->dropColumn([
                'score_listening',
                'score_reading',
                'score_writing',
                'score_speaking',
                'evaluation_date',
            ]);
        });
    }
};
