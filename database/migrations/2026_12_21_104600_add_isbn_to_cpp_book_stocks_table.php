<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cpp_book_stocks', function (Blueprint $table) {
            if (!Schema::hasColumn('cpp_book_stocks', 'cpp_book_isbn_id')) {
                $table->foreignId('cpp_book_isbn_id')
                    ->nullable()
                    ->after('vendor')
                    ->constrained('cpp_book_isbns')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('cpp_book_stocks', 'isbn')) {
                $table->string('isbn', 50)
                    ->nullable()
                    ->after('cpp_book_isbn_id')
                    ->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('cpp_book_stocks', function (Blueprint $table) {
            if (Schema::hasColumn('cpp_book_stocks', 'cpp_book_isbn_id')) {
                $table->dropConstrainedForeignId('cpp_book_isbn_id');
            }

            if (Schema::hasColumn('cpp_book_stocks', 'isbn')) {
                $table->dropColumn('isbn');
            }
        });
    }
};