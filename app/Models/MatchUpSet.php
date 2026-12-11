<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MatchUpSet extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'language',
        'topic_type',
        'audience_level',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function topicTypes(): array
    {
        return [
            'qa_pair' => 'Tanya - Jawab',
            'sentence_pattern' => 'Pola Kalimat & Partikel',
            'vocab_image' => 'Kosakata Bergambar',
        ];
    }

    public static function audienceLevels(): array
    {
        return [
            'general' => 'Umum / Semua Level',
            'beginner' => 'Dasar / Pemula',
            'intermediate' => 'Menengah',
            'advanced' => 'Lanjutan',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pairs(): HasMany
    {
        return $this->hasMany(MatchUpPair::class)->orderBy('sort_order')->orderBy('id');
    }
}