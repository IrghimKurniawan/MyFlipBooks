
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_pages', function (Blueprint $table) {
            $table->id();

            // Relasi ke buku
            $table->foreignId('book_id')
                ->constrained()
                ->cascadeOnDelete();

            // Nomor halaman
            $table->unsignedInteger('page_number');

            // Lokasi gambar halaman
            $table->string('image_path');

            // Ukuran gambar dalam byte
            $table->unsignedBigInteger('file_size')->nullable();

            $table->timestamps();

            // Satu buku tidak boleh punya nomor halaman duplikat
            $table->unique(['book_id', 'page_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_pages');
    }
};
