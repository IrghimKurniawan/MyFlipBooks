<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('quizzes', function (Blueprint $table) {

            $table->id();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('title');

            $table->text('description')->nullable();

            $table->enum('status', [
                'draft',
                'published'
            ])->default('draft');

            $table->boolean('is_shared')->default(false);

            $table->timestamps();

            $table->softDeletes();

            $table->index(['status', 'is_shared']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quizzes');
    }
};