<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('book_assignments', 'expires_at')) {
            Schema::table('book_assignments', function (Blueprint $table) {
                $table->timestamp('expires_at')
                    ->nullable()
                    ->after('parent_id');
            });
        }
    }

    public function down(): void
    {
        // Tidak menghapus kolom karena sudah tersedia
        // sebelum migration ini dijalankan.
    }
};