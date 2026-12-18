<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('marketing_records')) {
            return;
        }

        Schema::table('marketing_records', function (Blueprint $table) {
            if (!Schema::hasColumn('marketing_records', 'first_name')) {
                $table->string('first_name', 100)->nullable()->after('full_name');
            }
            if (!Schema::hasColumn('marketing_records', 'last_name')) {
                $table->string('last_name', 100)->nullable()->after('first_name');
            }
            if (!Schema::hasColumn('marketing_records', 'gender')) {
                $table->string('gender', 30)->nullable()->after('last_name');
            }
            if (!Schema::hasColumn('marketing_records', 'address')) {
                $table->text('address')->nullable()->after('email');
            }
            if (!Schema::hasColumn('marketing_records', 'city')) {
                $table->string('city', 100)->nullable()->after('address');
            }
            if (!Schema::hasColumn('marketing_records', 'post_code')) {
                $table->string('post_code', 25)->nullable()->after('city');
            }
            if (!Schema::hasColumn('marketing_records', 'place_of_birth')) {
                $table->string('place_of_birth', 100)->nullable()->after('birth_date');
            }
            if (!Schema::hasColumn('marketing_records', 'national_id')) {
                $table->string('national_id', 60)->nullable()->after('place_of_birth');
            }
            if (!Schema::hasColumn('marketing_records', 'activate_parent_account')) {
                $table->boolean('activate_parent_account')->default(false)->after('national_id');
            }
            if (!Schema::hasColumn('marketing_records', 'whatsapp_number')) {
                $table->string('whatsapp_number', 40)->nullable()->after('phone');
            }
            if (!Schema::hasColumn('marketing_records', 'known_from')) {
                $table->string('known_from', 150)->nullable()->after('whatsapp_number');
            }
            if (!Schema::hasColumn('marketing_records', 'purpose_of_study')) {
                $table->string('purpose_of_study', 150)->nullable()->after('known_from');
            }
            if (!Schema::hasColumn('marketing_records', 'why_choose_kukche')) {
                $table->text('why_choose_kukche')->nullable()->after('purpose_of_study');
            }
            if (!Schema::hasColumn('marketing_records', 'any_basics')) {
                $table->string('any_basics', 100)->nullable()->after('why_choose_kukche');
            }
            if (!Schema::hasColumn('marketing_records', 'age')) {
                $table->unsignedSmallInteger('age')->nullable()->after('any_basics');
            }
            if (!Schema::hasColumn('marketing_records', 'learning_mode')) {
                $table->string('learning_mode', 30)->nullable()->after('age'); // Online / Offline
            }
            if (!Schema::hasColumn('marketing_records', 'class_tier')) {
                $table->string('class_tier', 40)->nullable()->after('learning_mode'); // Reguler / Premiere
            }
            if (!Schema::hasColumn('marketing_records', 'registration_date')) {
                $table->date('registration_date')->nullable()->after('class_tier');
            }
            if (!Schema::hasColumn('marketing_records', 'institution_name')) {
                $table->string('institution_name', 150)->nullable()->after('registration_date'); // School / University / Company
            }
            if (!Schema::hasColumn('marketing_records', 'language_1')) {
                $table->string('language_1', 80)->nullable()->after('institution_name');
            }
            if (!Schema::hasColumn('marketing_records', 'program_1')) {
                $table->string('program_1', 100)->nullable()->after('language_1');
            }
            if (!Schema::hasColumn('marketing_records', 'speed_1')) {
                $table->string('speed_1', 80)->nullable()->after('program_1');
            }
            if (!Schema::hasColumn('marketing_records', 'package_type_1')) {
                $table->string('package_type_1', 100)->nullable()->after('speed_1');
            }
            if (!Schema::hasColumn('marketing_records', 'registered_branch_1')) {
                $table->string('registered_branch_1', 100)->nullable()->after('package_type_1');
            }
            if (!Schema::hasColumn('marketing_records', 'level')) {
                $table->string('level', 80)->nullable()->after('registered_branch_1');
            }
            if (!Schema::hasColumn('marketing_records', 'start_date')) {
                $table->date('start_date')->nullable()->after('level');
            }
            if (!Schema::hasColumn('marketing_records', 'schedule')) {
                $table->string('schedule', 150)->nullable()->after('start_date');
            }
            if (!Schema::hasColumn('marketing_records', 'source_information')) {
                $table->string('source_information', 150)->nullable()->after('schedule');
            }
            if (!Schema::hasColumn('marketing_records', 'religion')) {
                $table->string('religion', 60)->nullable()->after('source_information');
            }
            if (!Schema::hasColumn('marketing_records', 'parent_name')) {
                $table->string('parent_name', 120)->nullable()->after('religion');
            }
            if (!Schema::hasColumn('marketing_records', 'parent_number')) {
                $table->string('parent_number', 40)->nullable()->after('parent_name');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('marketing_records')) {
            return;
        }

        Schema::table('marketing_records', function (Blueprint $table) {
            $cols = [
                'first_name','last_name','gender','address','city','post_code',
                'place_of_birth','national_id','activate_parent_account','whatsapp_number',
                'known_from','purpose_of_study','why_choose_kukche','any_basics','age',
                'learning_mode','class_tier','registration_date','institution_name',
                'language_1','program_1','speed_1','package_type_1','registered_branch_1',
                'level','start_date','schedule','source_information','religion',
                'parent_name','parent_number'
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('marketing_records', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};