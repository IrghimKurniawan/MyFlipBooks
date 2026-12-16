<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('homework_submissions', function (Blueprint $table) {

            $table->id();

            // Murid yang mengumpulkan tugas
            $table->foreignId('student_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Pengajar yang memeriksa tugas
            $table->foreignId('teacher_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Informasi tugas
            $table->string('title', 255);

            $table->text('description')->nullable();

            // File tugas
            $table->string('file_path');

            $table->string('original_filename');

            // Status pemeriksaan
            $table->enum('status', [
                'submitted',
                'reviewed',
            ])->default('submitted');

            // Catatan dari pengajar
            $table->text('feedback')->nullable();

            // Waktu pemeriksaan
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->index(['student_id', 'status']);

            $table->index(['teacher_id', 'status']);

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('homework_submissions');
    }
};