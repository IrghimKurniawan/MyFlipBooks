<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('unjumble_sets')) {
            Schema::create('unjumble_sets', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('title', 180);
                $table->string('language', 60)->index();
                $table->string('level', 40)->default('general');
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('unjumble_sentences')) {
            Schema::create('unjumble_sentences', function (Blueprint $table) {
                $table->id();
                $table->foreignId('unjumble_set_id')->constrained('unjumble_sets')->cascadeOnDelete();
                $table->text('sentence_text');
                $table->string('clue_text', 255)->nullable();
                $table->string('clue_image')->nullable();
                $table->string('delimiter', 20)->default('auto');
                $table->unsignedInteger('sort_order')->default(1);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('unjumble_sentences');
        Schema::dropIfExists('unjumble_sets');
    }
};