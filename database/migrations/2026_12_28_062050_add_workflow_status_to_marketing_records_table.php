<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('marketing_records')) {
            return;
        }

        Schema::table('marketing_records', function (Blueprint $table) {
            if (!Schema::hasColumn('marketing_records', 'workflow_status')) {
                $table->string('workflow_status', 50)->nullable()->index();
            }
        });

        DB::table('marketing_records')
            ->where('record_type', 'student_registration')
            ->whereNull('workflow_status')
            ->update(['workflow_status' => 'draft_sc']);
    }

    public function down(): void
    {
        if (!Schema::hasTable('marketing_records')) {
            return;
        }

        Schema::table('marketing_records', function (Blueprint $table) {
            if (Schema::hasColumn('marketing_records', 'workflow_status')) {
                $table->dropColumn('workflow_status');
            }
        });
    }
};