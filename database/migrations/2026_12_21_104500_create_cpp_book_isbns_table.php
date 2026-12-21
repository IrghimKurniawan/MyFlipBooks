<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('cpp_book_isbns')) {
            return;
        }

        Schema::create('cpp_book_isbns', function (Blueprint $table) {
            $table->id();

            $table->string('isbn', 50)->unique();
            $table->string('code', 100)->nullable()->index();
            $table->string('book_name');
            $table->unsignedInteger('minimum_stock')->default(0);
            $table->string('type')->nullable();
            $table->decimal('selling_price', 15, 2)->default(0);
            $table->string('vendor')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cpp_book_isbns');
    }
};