<?php

namespace Database\Seeders;

use App\Models\Quiz;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class QuizEssaySeeder extends Seeder
{
    public function run(): void
    {
        // Ambil akun WRM atau AA yang masih aktif
        $user = User::whereIn('role', ['wrm', 'aa'])
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('access_expires_at')
                    ->orWhere('access_expires_at', '>', now());
            })
            ->first();

        if (!$user) {
            $this->command->error('Akun WRM atau AA aktif tidak ditemukan.');
            return;
        }

        // Sesuaikan dengan konfigurasi bahasa quiz
        $language = collect(config('quiz.languages', []))
            ->search(function ($label, $key) {
                return in_array(strtolower((string) $key), [
                    'zh',
                    'zh-cn',
                    'cn',
                    'mandarin',
                    'chinese',
                ], true)
                    || str_contains(strtolower((string) $label), 'mandarin')
                    || str_contains(strtolower((string) $label), 'chinese');
            });

        if ($language === false) {
            $this->command->error('Bahasa Mandarin tidak ditemukan di config/quiz.php.');
            return;
        }

        $title = '[TEST] Mandarin Basic - Mixed Quiz';

        // Hindari duplikasi jika seeder dijalankan ulang
        if (Quiz::where('title', $title)->exists()) {
            $this->command->warn('Quiz testing sudah tersedia.');
            return;
        }

        DB::transaction(function () use ($user, $language, $title) {

            // ==========================
            // CREATE QUIZ
            // ==========================

            $quiz = Quiz::create([
                'created_by' => $user->id,
                'title' => $title,
                'language' => $language,
                'description' => 'Quiz testing pilihan ganda dan essay.',
                'status' => 'published',
                'is_shared' => true,
            ]);


            // ==========================
            // QUESTIONS
            // ==========================

            $questions = [

                [
                    'type' => 'multiple_choice',
                    'question' => 'Apa arti dari 你好 (Nǐ hǎo)?',
                    'points' => 20,
                    'time_limit' => 30,
                    'options' => [
                        'Halo',
                        'Terima kasih',
                        'Selamat malam',
                        'Sampai jumpa',
                    ],
                    'correct_option' => 0,
                ],

                [
                    'type' => 'multiple_choice',
                    'question' => 'Bagaimana cara mengucapkan terima kasih dalam bahasa Mandarin?',
                    'points' => 20,
                    'time_limit' => 30,
                    'options' => [
                        '再见 (Zàijiàn)',
                        '谢谢 (Xièxie)',
                        '你好 (Nǐ hǎo)',
                        '早上好 (Zǎoshang hǎo)',
                    ],
                    'correct_option' => 1,
                ],

                [
                    'type' => 'essay',
                    'question' => 'Perkenalkan diri kamu menggunakan bahasa Mandarin minimal tiga kalimat.',
                    'points' => 30,
                    'time_limit' => 180,
                    'answer_guide' =>
                        "Nama: 10 poin.\n" .
                        "Asal negara: 10 poin.\n" .
                        "Hobi: 10 poin.\n\n" .
                        "Contoh jawaban:\n" .
                        "你好，我叫安迪。\n" .
                        "我来自印度尼西亚。\n" .
                        "我喜欢学习汉语。",
                ],

                [
                    'type' => 'essay',
                    'question' => 'Jelaskan perbedaan penggunaan 你好 (Nǐ hǎo) dan 您好 (Nín hǎo), beserta contohnya.',
                    'points' => 30,
                    'time_limit' => 180,
                    'answer_guide' =>
                        "Penjelasan 你好: 10 poin.\n" .
                        "Penjelasan 您好: 10 poin.\n" .
                        "Contoh penggunaan: 10 poin.",
                ],

            ];


            // ==========================
            // SAVE QUESTIONS
            // ==========================

            foreach ($questions as $index => $data) {

                $question = $quiz->questions()->create([
                    'type' => $data['type'],
                    'question' => $data['question'],
                    'points' => $data['points'],
                    'time_limit' => $data['time_limit'],
                    'answer_guide' => $data['answer_guide'] ?? null,
                    'position' => $index + 1,
                ]);

                // Essay tidak membutuhkan pilihan jawaban
                if ($data['type'] === 'essay') {
                    continue;
                }

                foreach ($data['options'] as $optionIndex => $option) {

                    $question->options()->create([
                        'option_text' => $option,
                        'is_correct' =>
                            $optionIndex === $data['correct_option'],
                        'position' => $optionIndex + 1,
                    ]);

                }

            }

        });

        $this->command->info('Quiz Essay Seeder berhasil dijalankan!');
    }
}