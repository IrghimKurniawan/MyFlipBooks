<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DummyUserSeeder extends Seeder
{
    public function run(): void
    {
        // Hanya dijalankan untuk development dan testing
        if (!app()->environment(['local', 'testing'])) {
            $this->command->error(
                'Seeder dummy hanya boleh dijalankan di environment local/testing.'
            );

            return;
        }

        // ==========================
        // KONFIGURASI BAHASA
        // ==========================

        $languages = collect(config('folder.languages', []))
            ->except(['ref'])
            ->keys()
            ->values();

        if ($languages->isEmpty()) {
            $this->command->error(
                'Konfigurasi bahasa tidak ditemukan.'
            );

            return;
        }

        $password = 'password123';

        // ==========================
        // 5 AKUN PENGAJAR
        // ==========================

        $teachers = [
            [
                'name' => 'Harry Kane',
                'email' => 'kane.myflipbook.dummy@gmail.com',
                'language' => 'en',
            ],
            [
                'name' => 'Takefusa Kubo',
                'email' => 'kubo.myflipbook.dummy@gmail.com',
                'language' => 'ja',
            ],
            [
                'name' => 'Son Heung-min',
                'email' => 'son.myflipbook.dummy@gmail.com',
                'language' => 'ko',
            ],
            [
                'name' => 'Mohamed Salah',
                'email' => 'salah.myflipbook.dummy@gmail.com',
                'language' => 'ar',
            ],
            [
                'name' => 'Toni Kroos',
                'email' => 'kroos.myflipbook.dummy@gmail.com',
                'language' => 'de',
            ],
        ];

        // Validasi kode bahasa pengajar
        foreach ($teachers as $teacher) {
            if (!$languages->contains($teacher['language'])) {
                $this->command->error(
                    'Kode bahasa tidak tersedia: '
                    . $teacher['language']
                );

                return;
            }
        }

        // ==========================
        // 10 AKUN MURID
        // ==========================

        $students = [
            'Lionel Messi',
            'Cristiano Ronaldo',
            'Neymar Jr',
            'Kylian Mbappe',
            'Erling Haaland',
            'Jude Bellingham',
            'Vinicius Junior',
            'Lamine Yamal',
            'Cole Palmer',
            'Jay Idzes',
        ];

        $created = 0;
        $skipped = 0;

        // ==========================
        // INSERT DATABASE
        // ==========================

        DB::transaction(function () use ($teachers, $students, $languages, $password, &$created, &$skipped) {

            // CREATE PENGAJAR

            foreach ($teachers as $teacher) {

                $success = $this->createDummyUser(
                    $teacher['name'],
                    $teacher['email'],
                    'pengajar',
                    $teacher['language'],
                    $password
                );

                $success ? $created++ : $skipped++;
            }

            // CREATE MURID

            foreach ($students as $student) {

                $email = Str::slug($student, '.')
                    . '.myflipbook.dummy@gmail.com';

                $success = $this->createDummyUser(
                    $student,
                    $email,
                    'murid',
                    $languages->random(),
                    $password
                );

                $success ? $created++ : $skipped++;
            }
        });

        // ==========================
        // OUTPUT
        // ==========================

        $this->command->newLine();
        $this->command->info('Dummy User Seeder selesai!');
        $this->command->info('Akun baru: ' . $created);
        $this->command->info('Akun dilewati: ' . $skipped);
        $this->command->info('Password default: ' . $password);
        $this->command->info('Masa berlaku akses: 180 hari');
    }

    // ==========================
    // CREATE DUMMY USER
    // ==========================

    private function createDummyUser(
        string $name,
        string $email,
        string $role,
        string $language,
        string $password
    ): bool {

        // Cegah duplikasi termasuk akun soft delete

        $exists = User::withTrashed()
            ->where('email', $email)
            ->exists();

        if ($exists) {
            $this->command->warn('Dilewati: ' . $email);

            return false;
        }

        $user = new User();

        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => $role,
            'language' => $language,
            'is_active' => true,
            'access_expires_at' => now()->addDays(180),
            'email_verified_at' => now(),
        ]);

        $user->save();

        $this->command->info(
            '[' . strtoupper($role) . '] '
            . $name . ' - ' . $language
        );

        return true;
    }
}