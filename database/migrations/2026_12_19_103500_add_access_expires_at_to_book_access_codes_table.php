<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('book_access_codes', 'access_expires_at')) {
            Schema::table('book_access_codes', function (Blueprint $table) {
                $table->timestamp('access_expires_at')->nullable()->after('access_days');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('book_access_codes', 'access_expires_at')) {
            Schema::table('book_access_codes', function (Blueprint $table) {
                $table->dropColumn('access_expires_at');
            });
        }
    }
};