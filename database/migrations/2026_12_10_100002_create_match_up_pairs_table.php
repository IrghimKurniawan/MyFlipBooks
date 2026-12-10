<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_up_pairs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_up_set_id')->constrained('match_up_sets')->cascadeOnDelete();
            $table->string('left_text');
            $table->string('left_subtext')->nullable();
            $table->string('left_image')->nullable();
            $table->string('right_text');
            $table->string('right_subtext')->nullable();
            $table->string('right_image')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_up_pairs');
    }
};
