<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cpp_activity_logs', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name');

            $table->string('module', 30);
            $table->string('action', 30);

            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label');

            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();

            $table->string('source', 20)->default('manual');

            $table->timestamps();

            $table->index(['module', 'action']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cpp_activity_logs');
    }
};