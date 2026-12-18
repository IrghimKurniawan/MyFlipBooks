<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('marketing_records') && Schema::hasColumn('marketing_records', 'platform_source')) {
            try {
                DB::statement("ALTER TABLE `marketing_records` MODIFY `platform_source` VARCHAR(150) NULL");
            } catch (\Throwable $e) {
            }
        }
    }

    public function down(): void
    {
    }
};