<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dashboard_notifications')) {
            return;
        }

        Schema::create('dashboard_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('recipient_id')->nullable()->index();
            $table->string('recipient_role', 32)->nullable()->index(); // wrm, aa, pengajar, murid, atau staff_group
            $table->string('type', 40)->index(); // new_registration, chat_from_user, chat_reply_from_staff
            $table->string('title', 160);
            $table->text('body');
            $table->string('target_url', 255)->nullable();
            $table->string('dedupe_key', 190)->nullable()->unique();
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_notifications');
    }
};
