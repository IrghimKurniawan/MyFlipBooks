<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("
            ALTER TABLE users
            MODIFY COLUMN role
            ENUM('wrm', 'aa', 'pengajar', 'murid', 'princecpp')
            NOT NULL DEFAULT 'murid'
        ");
    }

    public function down(): void
    {
        if (DB::table('users')->where('role', 'princecpp')->exists()) {
            throw new \RuntimeException(
                'Masih terdapat akun PrinceCPP.'
            );
        }

        DB::statement("
            ALTER TABLE users
            MODIFY COLUMN role
            ENUM('wrm', 'aa', 'pengajar', 'murid')
            NOT NULL DEFAULT 'murid'
        ");
    }
};