
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();

            // Relasi pengguna
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            // Relasi kategori
            $table->foreignId('category_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            // Informasi buku
            $table->string('title');
            $table->text('description')->nullable();

            // File PDF asli
            $table->string('original_file_path');

            // Thumbnail cover
            $table->string('thumbnail_path')->nullable();

            // Informasi file
            $table->unsignedInteger('total_pages')->default(0);
            $table->unsignedBigInteger('file_size')->nullable();

            // Status pemrosesan PDF
            $table->string('processing_status')->default('uploading');

            // Pengaturan akses
            $table->string('visibility')->default('private');
            $table->boolean('allow_download')->default(false);

            $table->timestamps();

            // Index
            $table->index('processing_status');
            $table->index('visibility');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
