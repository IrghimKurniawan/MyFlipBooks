<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('teaching_schedules')) {
            Schema::create('teaching_schedules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('teacher_name');
                $table->string('language', 100)->nullable();
                $table->unsignedTinyInteger('day_of_week')->nullable(); // 0=Minggu, 1=Senin ... 6=Sabtu
                $table->date('schedule_date')->nullable(); // Opsional jika jadwal tanggal spesifik
                $table->date('valid_until')->nullable(); // Masa aktif dari kolom Akhir
                $table->string('start_time', 10); // Contoh: 18:30
                $table->string('end_time', 10);   // Contoh: 20:30
                $table->string('class_name');     // Contoh: ALIF (OFF/AD/PS)
                $table->string('topic')->nullable();
                $table->string('book_title')->nullable();
                $table->unsignedInteger('student_count')->default(1);
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('teaching_schedules');
    }
};
