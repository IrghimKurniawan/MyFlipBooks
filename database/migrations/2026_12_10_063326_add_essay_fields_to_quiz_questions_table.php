<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('quiz_questions', function (Blueprint $table) {

            $table->string('type', 20)
                ->default('multiple_choice')
                ->after('question');

            $table->text('answer_guide')
                ->nullable()
                ->after('type');

        });
    }

    public function down(): void
    {
        Schema::table('quiz_questions', function (Blueprint $table) {

            $table->dropColumn([
                'type',
                'answer_guide'
            ]);

        });
    }
};