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
            if (!Schema::hasColumn('marketing_records', 'assigned_roles')) {
                $table->string('assigned_roles', 100)->nullable()->after('record_type');
            }
            if (!Schema::hasColumn('marketing_records', 'sent_to_role')) {
                $table->string('sent_to_role', 30)->nullable()->after('assigned_roles');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('marketing_records')) {
            return;
        }

        Schema::table('marketing_records', function (Blueprint $table) {
            if (Schema::hasColumn('marketing_records', 'sent_to_role')) {
                $table->dropColumn('sent_to_role');
            }
            if (Schema::hasColumn('marketing_records', 'assigned_roles')) {
                $table->dropColumn('assigned_roles');
            }
        });
    }
};