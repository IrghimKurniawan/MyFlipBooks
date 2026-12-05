<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {

            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('category_id')
                ->nullable()
                ->constrained('categories')
                ->nullOnDelete();

            $table->string('title');

            $table->text('description')->nullable();

            $table->string('original_file_path');

            $table->string('thumbnail_path')->nullable();

            $table->unsignedInteger('total_pages')->default(0);

            $table->unsignedBigInteger('file_size')->nullable();

            $table->string('processing_status')
                ->default('uploading');

            $table->string('visibility')
                ->default('private');

            $table->boolean('allow_download')
                ->default(false);

            $table->timestamps();

            $table->index('processing_status');

            $table->index('visibility');

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
