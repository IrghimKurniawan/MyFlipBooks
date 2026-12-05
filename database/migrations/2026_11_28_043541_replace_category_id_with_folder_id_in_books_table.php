<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {

            $table->dropForeign(['category_id']);

            $table->dropColumn('category_id');

            $table->foreignId('folder_id')
                ->nullable()
                ->after('user_id')
                ->constrained('folders')
                ->nullOnDelete();

        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {

            $table->dropForeign(['folder_id']);

            $table->dropColumn('folder_id');

            $table->foreignId('category_id')
                ->nullable()
                ->after('user_id')
                ->constrained('categories')
                ->nullOnDelete();

        });
    }
};
