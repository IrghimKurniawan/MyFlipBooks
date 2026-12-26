<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cpp_book_stocks') && ! Schema::hasColumn('cpp_book_stocks', 'book_id')) {
            Schema::table('cpp_book_stocks', function (Blueprint $table) {
                $column = $table->foreignId('book_id')->nullable();

                if (Schema::hasColumn('cpp_book_stocks', 'book_name')) {
                    $column->after('book_name');
                }

                $column->constrained('books')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('cpp_book_stocks') && Schema::hasColumn('cpp_book_stocks', 'book_id')) {
            Schema::table('cpp_book_stocks', function (Blueprint $table) {
                $table->dropConstrainedForeignId('book_id');
            });
        }
    }
};