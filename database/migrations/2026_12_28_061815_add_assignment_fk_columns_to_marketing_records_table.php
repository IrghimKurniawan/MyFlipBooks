<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('marketing_records')) {
            return;
        }

        Schema::table('marketing_records', function (Blueprint $table) {
            if (!Schema::hasColumn('marketing_records', 'study_consultant_id')) {
                $table->unsignedBigInteger('study_consultant_id')->nullable()->index();
            }
            if (!Schema::hasColumn('marketing_records', 'teacher_id')) {
                $table->unsignedBigInteger('teacher_id')->nullable()->index();
            }
            if (!Schema::hasColumn('marketing_records', 'coursebook_id')) {
                $table->unsignedBigInteger('coursebook_id')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('marketing_records')) {
            return;
        }

        Schema::table('marketing_records', function (Blueprint $table) {
            foreach (['study_consultant_id', 'teacher_id', 'coursebook_id'] as $col) {
                if (Schema::hasColumn('marketing_records', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};