<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY COLUMN role VARCHAR(50) NOT NULL DEFAULT 'murid'");
    }

    public function down(): void
    {
        // Biarkan VARCHAR agar data role marketing tidak terhapus saat rollback
    }
};
