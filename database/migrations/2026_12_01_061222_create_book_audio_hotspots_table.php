
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_audio_hotspots', function (Blueprint $table) {

            $table->id();

            $table->foreignId('book_id')
                ->constrained('books')
                ->cascadeOnDelete();

            $table->unsignedInteger('page_number');

            $table->string('title');

            $table->string('audio_path');

            $table->decimal('position_x', 5, 2)
                ->default(50);

            $table->decimal('position_y', 5, 2)
                ->default(50);

            $table->boolean('loop')->default(false);

            $table->timestamps();

            $table->index(['book_id', 'page_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_audio_hotspots');
    }
};
