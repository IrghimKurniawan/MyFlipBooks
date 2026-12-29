<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cpp_shipments', function (Blueprint $table) {
            $table->string('ebook_email_status', 20)
                ->default('pending');

            $table->timestamp('ebook_email_sent_at')
                ->nullable();

            $table->string('ebook_email_sent_to')
                ->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cpp_shipments', function (Blueprint $table) {
            $table->dropColumn([
                'ebook_email_status',
                'ebook_email_sent_at',
                'ebook_email_sent_to',
            ]);
        });
    }
};
