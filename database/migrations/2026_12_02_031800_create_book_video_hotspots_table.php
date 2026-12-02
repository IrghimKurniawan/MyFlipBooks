<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_video_hotspots', function (Blueprint $table) {

            $table->id();

            $table->foreignId('book_id')
                ->constrained('books')
                ->cascadeOnDelete();

            $table->unsignedInteger('page_number');

            $table->string('title');

            $table->string('video_path');

            $table->decimal('position_x', 5, 2)->default(50);

            $table->decimal('position_y', 5, 2)->default(50);

            $table->unsignedSmallInteger('size')->default(42);

            $table->timestamps();

            $table->index(['book_id', 'page_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_video_hotspots');
    }
};
