<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_access_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('label', 150)->nullable();
            $table->unsignedBigInteger('folder_id')->nullable()->index();
            $table->unsignedInteger('access_days')->nullable();
            $table->unsignedInteger('max_uses')->default(1);
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('book_access_code_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('access_code_id')->constrained('book_access_codes')->cascadeOnDelete();
            $table->foreignId('book_id')->constrained('books')->cascadeOnDelete();
            $table->unique(['access_code_id', 'book_id'], 'baci_code_book_unique');
        });

        Schema::create('book_access_code_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('access_code_id')->constrained('book_access_codes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('books_granted')->default(0);
            $table->timestamp('redeemed_at');
            $table->unique(['access_code_id', 'user_id'], 'bacr_code_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_access_code_redemptions');
        Schema::dropIfExists('book_access_code_items');
        Schema::dropIfExists('book_access_codes');
    }
};