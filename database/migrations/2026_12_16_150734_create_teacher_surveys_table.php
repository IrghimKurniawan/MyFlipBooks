<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_surveys', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('teacher_id')->index();
            $table->unsignedBigInteger('schedule_id')->nullable()->index();
            $table->unsignedInteger('meeting_number')->default(1);
            $table->string('meeting_title')->nullable();
            $table->date('meeting_date')->nullable();
            $table->string('branch_name')->nullable()->index();
            $table->string('language')->nullable()->index();
            $table->string('respondent_hash')->index();
            $table->unsignedTinyInteger('rating_clarity')->default(5);
            $table->unsignedTinyInteger('rating_interaction')->default(5);
            $table->unsignedTinyInteger('rating_punctuality')->default(5);
            $table->decimal('average_score', 3, 2)->default(5.00);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['respondent_hash', 'meeting_number', 'schedule_id'], 'teacher_surveys_unique_respondent');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_surveys');
    }
};
