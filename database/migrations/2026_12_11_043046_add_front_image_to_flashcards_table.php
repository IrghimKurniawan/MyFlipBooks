<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('flashcards') && !Schema::hasColumn('flashcards', 'front_image')) {
            Schema::table('flashcards', function (Blueprint $table) {
                $table->string('front_image')->nullable()->after('front_sub');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('flashcards') && Schema::hasColumn('flashcards', 'front_image')) {
            Schema::table('flashcards', function (Blueprint $table) {
                $table->dropColumn('front_image');
            });
        }
    }
};