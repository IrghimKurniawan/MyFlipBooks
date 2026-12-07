<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Quiz;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class QuizSeeder extends Seeder
{
    public function run(): void
    {
        // Ambil akun WRM yang sudah tersedia
        $wrm = User::where('role', 'wrm')
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if (!$wrm) {
            $this->command->error(
                'Akun WRM aktif belum tersedia.'
            );

            return;
        }

        $quizzes = [

            // ==========================
            // QUIZ BAHASA INGGRIS
            // ==========================

            [
                'title' => 'Bahasa Inggris Dasar',
                'description' => 'Latihan kosakata bahasa Inggris.',
                'questions' => [

                    [
                        'question' => 'Apa arti dari kata Book?',
                        'options' => [
                            'Meja',
                            'Buku',
                            'Kursi',
                            'Pintu'
                        ],
                        'correct' => 1,
                    ],

                    [
                        'question' => 'Apa bahasa Inggris dari Kucing?',
                        'options' => [
                            'Dog',
                            'Bird',
                            'Cat',
                            'Fish'
                        ],
                        'correct' => 2,
                    ],

                    [
                        'question' => 'Good Morning berarti?',
                        'options' => [
                            'Selamat Pagi',
                            'Selamat Siang',
                            'Selamat Malam',
                            'Selamat Jalan'
                        ],
                        'correct' => 0,
                    ],

                    [
                        'question' => 'Apa arti dari Beautiful?',
                        'options' => [
                            'Besar',
                            'Kecil',
                            'Cepat',
                            'Indah'
                        ],
                        'correct' => 3,
                    ],

                    [
                        'question' => 'Apa bahasa Inggris dari Sekolah?',
                        'options' => [
                            'Hospital',
                            'School',
                            'Market',
                            'Office'
                        ],
                        'correct' => 1,
                    ],

                ],
            ],


            // ==========================
            // QUIZ MATEMATIKA
            // ==========================

            [
                'title' => 'Matematika Dasar',
                'description' => 'Latihan operasi hitung dasar.',
                'questions' => [

                    [
                        'question' => 'Berapakah hasil 12 + 8?',
                        'options' => [
                            '18',
                            '19',
                            '20',
                            '21'
                        ],
                        'correct' => 2,
                    ],

                    [
                        'question' => 'Berapakah hasil 9 x 7?',
                        'options' => [
                            '63',
                            '56',
                            '72',
                            '81'
                        ],
                        'correct' => 0,
                    ],

                    [
                        'question' => 'Berapakah hasil 100 / 5?',
                        'options' => [
                            '10',
                            '15',
                            '25',
                            '20'
                        ],
                        'correct' => 3,
                    ],

                    [
                        'question' => 'Berapakah hasil 15 - 9?',
                        'options' => [
                            '5',
                            '6',
                            '7',
                            '8'
                        ],
                        'correct' => 1,
                    ],

                    [
                        'question' => 'Berapakah hasil 8 x 8?',
                        'options' => [
                            '48',
                            '56',
                            '64',
                            '72'
                        ],
                        'correct' => 2,
                    ],

                ],
            ],


            // ==========================
            // QUIZ WEB DEVELOPMENT
            // ==========================

            [
                'title' => 'Dasar Web Development',
                'description' => 'Pengenalan HTML, CSS, dan JavaScript.',
                'questions' => [

                    [
                        'question' => 'Apa kepanjangan dari HTML?',
                        'options' => [
                            'HyperText Markup Language',
                            'HyperText Machine Language',
                            'HighText Markup Language',
                            'Hyper Transfer Machine Language'
                        ],
                        'correct' => 0,
                    ],

                    [
                        'question' => 'Apa fungsi utama CSS?',
                        'options' => [
                            'Mengelola database',
                            'Mengatur tampilan website',
                            'Mengatur server',
                            'Membuat database'
                        ],
                        'correct' => 1,
                    ],

                    [
                        'question' => 'Bahasa yang digunakan untuk interaksi pada browser adalah?',
                        'options' => [
                            'SQL',
                            'HTML',
                            'CSS',
                            'JavaScript'
                        ],
                        'correct' => 3,
                    ],

                    [
                        'question' => 'Tag HTML untuk membuat hyperlink adalah?',
                        'options' => [
                            '<p>',
                            '<div>',
                            '<a>',
                            '<img>'
                        ],
                        'correct' => 2,
                    ],

                    [
                        'question' => 'Laravel merupakan framework dari bahasa?',
                        'options' => [
                            'Python',
                            'PHP',
                            'Java',
                            'Ruby'
                        ],
                        'correct' => 1,
                    ],

                ],
            ],


            // ==========================
            // QUIZ PENGETAHUAN UMUM
            // ==========================

            [
                'title' => 'Pengetahuan Umum',
                'description' => 'Latihan wawasan dan pengetahuan umum.',
                'questions' => [

                    [
                        'question' => 'Planet terbesar dalam tata surya adalah?',
                        'options' => [
                            'Mars',
                            'Bumi',
                            'Jupiter',
                            'Venus'
                        ],
                        'correct' => 2,
                    ],

                    [
                        'question' => 'Berapa jumlah hari dalam satu minggu?',
                        'options' => [
                            '7',
                            '6',
                            '8',
                            '5'
                        ],
                        'correct' => 0,
                    ],

                    [
                        'question' => 'Hewan yang memiliki belalai adalah?',
                        'options' => [
                            'Singa',
                            'Harimau',
                            'Jerapah',
                            'Gajah'
                        ],
                        'correct' => 3,
                    ],

                    [
                        'question' => 'Samudra terbesar di dunia adalah?',
                        'options' => [
                            'Atlantik',
                            'Pasifik',
                            'Hindia',
                            'Arktik'
                        ],
                        'correct' => 1,
                    ],

                    [
                        'question' => 'Berapa jumlah bulan dalam satu tahun?',
                        'options' => [
                            '10',
                            '11',
                            '12',
                            '13'
                        ],
                        'correct' => 2,
                    ],

                ],
            ],


            // ==========================
            // QUIZ KOMPUTER
            // ==========================

            [
                'title' => 'Dasar Teknologi Komputer',
                'description' => 'Pengenalan perangkat keras dan perangkat lunak.',
                'questions' => [

                    [
                        'question' => 'Apa kepanjangan dari CPU?',
                        'options' => [
                            'Central Processing Unit',
                            'Computer Processing Utility',
                            'Central Program User',
                            'Computer Primary Unit'
                        ],
                        'correct' => 0,
                    ],

                    [
                        'question' => 'Perangkat untuk memasukkan teks ke komputer adalah?',
                        'options' => [
                            'Monitor',
                            'Printer',
                            'Keyboard',
                            'Speaker'
                        ],
                        'correct' => 2,
                    ],

                    [
                        'question' => 'Perangkat yang menampilkan gambar dari komputer adalah?',
                        'options' => [
                            'Mouse',
                            'Monitor',
                            'Keyboard',
                            'Microphone'
                        ],
                        'correct' => 1,
                    ],

                    [
                        'question' => 'Manakah yang merupakan sistem operasi?',
                        'options' => [
                            'Microsoft Word',
                            'Google Chrome',
                            'Adobe Photoshop',
                            'Windows'
                        ],
                        'correct' => 3,
                    ],

                    [
                        'question' => 'Apa kepanjangan dari RAM?',
                        'options' => [
                            'Read Access Machine',
                            'Random Access Memory',
                            'Rapid Application Memory',
                            'Remote Access Module'
                        ],
                        'correct' => 1,
                    ],

                ],
            ],

        ];


        // ==========================
        // INSERT DATABASE
        // ==========================

        DB::transaction(function () use ($quizzes, $wrm) {

            foreach ($quizzes as $data) {

                // Hindari duplikasi Quiz
                // Termasuk Quiz yang sudah di-soft delete

                $exists = Quiz::withTrashed()
                    ->where('created_by', $wrm->id)
                    ->where('title', $data['title'])
                    ->exists();

                if ($exists) {
                    continue;
                }

                // CREATE QUIZ

                $quiz = Quiz::create([
                    'created_by' => $wrm->id,
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'status' => 'published',
                    'is_shared' => true,
                ]);


                // CREATE QUESTIONS

                foreach ($data['questions'] as $index => $item) {

                    $question = $quiz->questions()->create([
                        'question' => $item['question'],
                        'points' => 20,
                        'time_limit' => 30,
                        'position' => $index + 1,
                    ]);


                    // CREATE OPTIONS

                    foreach ($item['options'] as $key => $option) {

                        $question->options()->create([
                            'option_text' => $option,
                            'is_correct' => $key === $item['correct'],
                            'position' => $key + 1,
                        ]);

                    }
                }

                $this->command->info(
                    'Quiz berhasil dibuat: ' . $quiz->title
                );
            }

        });

        $this->command->info('QuizSeeder selesai.');
    }
}
