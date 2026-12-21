<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('cpp_book_stocks') && Schema::hasColumn('cpp_book_stocks', 'code')) {
            DB::statement('ALTER TABLE cpp_book_stocks MODIFY code VARCHAR(100) NULL');
        }
    }

    public function down(): void
    {
        // Dibiarkan kosong agar rollback tidak gagal jika sudah ada baris dengan code NULL.
    }
};