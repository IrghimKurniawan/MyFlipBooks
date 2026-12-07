<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('quiz_sessions', function (Blueprint $table) {

            $table->id();

            $table->foreignId('quiz_id')
                ->constrained('quizzes')
                ->restrictOnDelete();

            $table->foreignId('host_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('join_code', 6)->unique();

            $table->string('title');

            $table->json('quiz_snapshot');

            $table->enum('status', [
                'waiting',
                'running',
                'finished',
                'cancelled'
            ])->default('waiting');

            $table->timestamps();
        });

        Schema::create('quiz_session_participants', function (Blueprint $table) {

            $table->id();

            $table->foreignId('session_id')
                ->constrained('quiz_sessions')
                ->cascadeOnDelete();

            $table->foreignId('student_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('joined_at')->nullable();

            $table->unique([
                'session_id',
                'student_id'
            ]);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_session_participants');

        Schema::dropIfExists('quiz_sessions');
    }
};
