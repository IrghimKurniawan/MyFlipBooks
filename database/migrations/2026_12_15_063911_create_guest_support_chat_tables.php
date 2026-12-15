<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('guest_support_conversations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email');
            $table->timestamps();
        });

        Schema::create('guest_support_messages', function (Blueprint $table) {
            $table->id();

            $table->foreignUuid('conversation_id')
                ->constrained('guest_support_conversations')
                ->cascadeOnDelete();

            $table->enum('sender_type', ['guest', 'admin']);

            $table->string('sender_name');

            $table->foreignId('admin_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('message');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_support_messages');
        Schema::dropIfExists('guest_support_conversations');
    }
};