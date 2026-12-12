<?php

namespace Database\Seeders;

use App\Models\MatchUpSet;
use App\Models\User;
use Illuminate\Database\Seeder;

class MatchUpSeeder extends Seeder
{
    public function run(): void
    {
        $authorId = User::query()->value('id');
        if (! $authorId) {
            return;
        }

        $sets = [
            [
                'title' => 'Tanya Jawab Dasar Mandarin (Kids)',
                'language' => 'Mandarin',
                'topic_type' => 'qa_pair',
                'audience_level' => 'kids',
                'description' => 'Jodohkan pertanyaan dasar sehari-hari dengan jawaban yang tepat.',
                'pairs' => [
                    [
                        'left_text' => '你叫什么名字？',
                        'left_subtext' => 'nǐ jiào shénme míngzi?',
                        'right_text' => '我叫……',
                        'right_subtext' => 'wǒ jiào ...',
                    ],
                    [
                        'left_text' => '你是哪国人？',
                        'left_subtext' => 'nǐ shì nǎ guó rén?',
                        'right_text' => '我是印尼人。',
                        'right_subtext' => 'wǒ shì Yìnní rén.',
                    ],
                    [
                        'left_text' => '你今年几岁？',
                        'left_subtext' => 'nǐ jīnnián jǐ suì?',
                        'right_text' => '我今年八岁。',
                        'right_subtext' => 'wǒ jīnnián bā suì.',
                    ],
                    [
                        'left_text' => '这是什么？',
                        'left_subtext' => 'zhè shì shénme?',
                        'right_text' => '这是苹果。',
                        'right_subtext' => 'zhè shì píngguǒ.',
                    ],
                ],
            ],
            [
                'title' => 'Pola Kalimat, Pecahan & Partikel (Kids)',
                'language' => 'Mandarin',
                'topic_type' => 'sentence_pattern',
                'audience_level' => 'kids',
                'description' => 'Latihan pola kalimat, lanjutan subjek-predikat, dan partikel dasar.',
                'pairs' => [
                    [
                        'left_text' => '想 + [Kata Kerja]',
                        'left_subtext' => 'xiǎng',
                        'right_text' => 'Menyatakan keinginan / mau melakukan sesuatu',
                        'right_subtext' => 'Contoh: 我想去',
                    ],
                    [
                        'left_text' => '我喜欢',
                        'left_subtext' => 'wǒ xǐhuan',
                        'right_text' => '喝咖啡和茶。',
                        'right_subtext' => 'hē kāfēi hé chá.',
                    ],
                    [
                        'left_text' => '吗',
                        'left_subtext' => 'ma',
                        'right_text' => 'Partikel tanya: 你是老师吗？',
                        'right_subtext' => 'nǐ shì lǎoshī ma?',
                    ],
                    [
                        'left_text' => '呢',
                        'left_subtext' => 'ne',
                        'right_text' => 'Menanyakan balik: 我很好，你呢？',
                        'right_subtext' => 'wǒ hěn hǎo, nǐ ne?',
                    ],
                ],
            ],
        ];

        foreach ($sets as $item) {
            $set = MatchUpSet::firstOrCreate(
                [
                    'title' => $item['title'],
                    'language' => $item['language'],
                ],
                [
                    'user_id' => $authorId,
                    'topic_type' => $item['topic_type'],
                    'audience_level' => $item['audience_level'],
                    'description' => $item['description'],
                    'is_active' => true,
                ]
            );

            if ($set->pairs()->count() === 0) {
                foreach ($item['pairs'] as $index => $pair) {
                    $set->pairs()->create([
                        'left_text' => $pair['left_text'],
                        'left_subtext' => $pair['left_subtext'] ?? null,
                        'right_text' => $pair['right_text'],
                        'right_subtext' => $pair['right_subtext'] ?? null,
                        'sort_order' => $index + 1,
                    ]);
                }
            }
        }
    }
}