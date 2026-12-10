<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flashcard_decks', function (Blueprint $table) {$table->id();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();$table->string('title');
            $table->string('language', 50);$table->string('category', 60);
            $table->text('description')->nullable();$table->timestamps();
        });

        Schema::create('flashcards', function (Blueprint $table) {$table->id();
            $table->foreignId('deck_id')->constrained('flashcard_decks')->cascadeOnDelete();$table->string('front_main');
            $table->string('front_sub')->nullable();$table->string('back_title');
            $table->text('back_detail')->nullable();$table->text('back_example')->nullable();
            $table->unsignedInteger('sort_order')->default(0);$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flashcards');
        Schema::dropIfExists('flashcard_decks');
    }
};
