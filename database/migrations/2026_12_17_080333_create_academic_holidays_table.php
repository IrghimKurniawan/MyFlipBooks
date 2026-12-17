<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_holidays', function (Blueprint $table) {
            $table->id();
            $table->date('holiday_date')->unique();
            $table->string('title', 180);
            $table->string('year', 4)->index();
            $table->string('target_group', 30)->default('peserta');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_holidays');
    }
};
