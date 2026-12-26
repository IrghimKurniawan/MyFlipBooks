<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('marketing_records', function (Blueprint $table) {

            $table->foreignId('study_consultant_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('teacher_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('coursebook_id')
                ->nullable()
                ->constrained('cpp_book_stocks')
                ->nullOnDelete();

            $table->unsignedSmallInteger('duration_minutes')
                ->nullable();

            $table->unsignedSmallInteger('total_lessons')
                ->nullable();

            $table->unsignedInteger('point')
                ->nullable();

        });
    }

    public function down(): void
    {
        Schema::table('marketing_records', function (Blueprint $table) {

            $table->dropConstrainedForeignId('study_consultant_id');
            $table->dropConstrainedForeignId('teacher_id');
            $table->dropConstrainedForeignId('coursebook_id');

            $table->dropColumn([
                'duration_minutes',
                'total_lessons',
                'point'
            ]);

        });
    }
};