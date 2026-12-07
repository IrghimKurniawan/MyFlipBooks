<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('session_id')
                ->constrained('quiz_sessions')
                ->restrictOnDelete();

            $table->foreignId('student_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->unsignedInteger('current_question')->default(0);

            $table->json('answers')->nullable();

            $table->timestamp('question_started_at')->nullable();

            $table->unsignedInteger('earned_points')->default(0);

            $table->decimal('score', 5, 2)->nullable();

            $table->timestamp('submitted_at')->nullable();

            $table->timestamps();

            $table->unique(['session_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempts');
    }
};