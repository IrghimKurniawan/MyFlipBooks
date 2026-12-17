<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cpp_group_options', function (Blueprint $table) {
            $table->id();
            $table->string('category', 30);
            $table->string('name', 80);
            $table->timestamps();

            $table->unique(['category', 'name']);
        });

        // Ambil pilihan yang sudah digunakan pada grup lama
        foreach (['branch', 'class_type'] as $category) {
            $values = DB::table('cpp_groups')
                ->whereNotNull($category)
                ->where($category, '!=', '')
                ->distinct()
                ->pluck($category);

            foreach ($values as $value) {
                DB::table('cpp_group_options')->insertOrIgnore([
                    'category' => $category,
                    'name' => $value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cpp_group_options');
    }
};