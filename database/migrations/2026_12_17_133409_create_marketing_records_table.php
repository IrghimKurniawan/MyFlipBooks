<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('marketing_records')) {
            Schema::create('marketing_records', function (Blueprint $table) {
                $table->id();
                $table->string('record_type', 40)->index(); // student_registration, lead, closing, after_sales, visitor, corporate_trial
                $table->string('marketing_role', 30)->nullable()->index(); // manager_marketing, marketing_so, marketing_sc, marketing_sosmed
                $table->unsignedBigInteger('created_by')->nullable()->index();

                // Data peserta / calon peserta / instansi
                $table->string('full_name');
                $table->string('phone', 40)->nullable();
                $table->string('email')->nullable();
                $table->date('birth_date')->nullable();
                $table->string('branch', 80)->nullable();
                $table->string('language_program', 80)->nullable();
                $table->string('platform_source', 60)->nullable(); // WhatsApp, Instagram, TikTok, Facebook, Website, Walk-in, dll.
                $table->string('organization_name', 120)->nullable(); // Untuk Corporate & Trial Class
                $table->unsignedInteger('participant_count')->nullable();
                $table->date('event_date')->nullable();

                // Status, closing & survey
                $table->string('status', 50)->default('new'); // new, follow_up, closing, lost, visited, trial_scheduled, completed
                $table->boolean('is_closing')->default(false);
                $table->decimal('closing_amount', 14, 2)->nullable();
                $table->unsignedTinyInteger('survey_rating')->nullable(); // 1 - 5
                $table->text('notes')->nullable();

                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_records');
    }
};