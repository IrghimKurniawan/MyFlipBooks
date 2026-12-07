<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('book_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained('books')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('parent_id')->nullable()
                ->constrained('book_assignments')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['book_id', 'recipient_id', 'assigned_by'], 'book_assignment_unique');
            $table->index(['recipient_id', 'book_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_assignments');
    }
};
