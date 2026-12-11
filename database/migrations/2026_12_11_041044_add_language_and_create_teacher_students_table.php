<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Program bahasa pengguna
        Schema::table('users', function (Blueprint $table) {

            $table->string('language', 100)
                ->nullable()
                ->after('role')
                ->index();

        });


        // Relasi pengajar dengan murid
        Schema::create('teacher_students', function (Blueprint $table) {

            $table->id();

            $table->foreignId('teacher_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('student_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('assigned_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique([
                'teacher_id',
                'student_id'
            ]);

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_students');

        Schema::table('users', function (Blueprint $table) {

            $table->dropIndex(['language']);

            $table->dropColumn('language');

        });
    }
};