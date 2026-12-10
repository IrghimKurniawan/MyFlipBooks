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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pairs(): HasMany
    {
        return $this->hasMany(MatchUpPair::class)->orderBy('sort_order');
    }

    public static function topicTypes(): array
    {
        return [
            'qa_pair' => 'Pasangan Tanya - Jawab',
            'sentence_pattern' => 'Pola Kalimat & Makna',
            'sentence_split' => 'Pecahan Kalimat (Subjek - Predikat)',
            'particle' => 'Partikel & Fungsi',
            'vocab' => 'Kosakata & Gambar',
        ];
    }

    public static function audienceLevels(): array
    {
        return [
            'kids' => 'Kids (Visual & Cerah)',
            'teen' => 'Remaja / Pelajar',
            'general' => 'Umum',
        ];
    }
}
