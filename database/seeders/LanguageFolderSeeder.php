<?php

namespace Database\Seeders;

use App\Models\Folder;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LanguageFolderSeeder extends Seeder
{
    public function run(): void
    {
        $languages = config('folder.languages', []);

        $users = User::where('role', 'wrm')->get();     

        if ($users->isEmpty()) {
            $this->command->warn(
                'Akun WRM belum tersedia.'
            );

            return;
        }

        DB::transaction(function () use ($users, $languages) {

            foreach ($users as $user) {

                foreach ($languages as $code => $name) {

                    Folder::firstOrCreate(
                        [
                            'user_id' => $user->id,
                            'name' => $name,
                        ],
                        [
                            'description' =>
                                'Kumpulan buku pembelajaran ' . $name,
                        ]
                    );

                }

            }

        });

        $this->command->info(
            'Seeder folder bahasa berhasil dijalankan.'
        );
    }
}