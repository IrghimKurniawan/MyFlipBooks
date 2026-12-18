<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('marketing_records')) {
            return;
        }

        Schema::table('marketing_records', function (Blueprint $table) {
            if (!Schema::hasColumn('marketing_records', 'sent_to_role')) {
                $table->string('sent_to_role', 40)->nullable()->index();
            }
            if (!Schema::hasColumn('marketing_records', 'sent_at')) {
                $table->timestamp('sent_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('marketing_records')) {
            return;
        }

        Schema::table('marketing_records', function (Blueprint $table) {
            foreach (['sent_to_role', 'sent_at'] as $col) {
                if (Schema::hasColumn('marketing_records', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};