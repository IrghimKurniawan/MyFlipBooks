<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cpp_groups', function (Blueprint $table) {
            $table->string('branch', 80)->nullable();
            $table->string('language', 50)->nullable();
            $table->string('class_type', 80)->nullable();
            $table->date('start_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cpp_groups', function (Blueprint $table) {
            $table->dropColumn([
                'branch',
                'language',
                'class_type',
                'start_date',
            ]);
        });
    }
};