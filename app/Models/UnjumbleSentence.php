<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class UnjumbleSentence extends Model
{
    use HasFactory;

    protected $fillable = [
        'unjumble_set_id',
        'sentence_text',
        'clue_text',
        'clue_image',
        'delimiter',
        'sort_order',
    ];

    public function set(): BelongsTo
    {
        return $this->belongsTo(UnjumbleSet::class, 'unjumble_set_id');
    }

    public function getClueImageUrlAttribute(): ?string
    {
        return $this->clue_image ? Storage::url($this->clue_image) : null;
    }

    /**
     * Pecah kalimat menjadi potongan kata/frasa sesuai urutan tata bahasa.
     * Jika delimiter = 'pipe', gunakan pemisah '|'.
     * Jika delimiter = 'auto', untuk teks CJK tanpa spasi pecah per karakter non-spasi,
     * atau untuk teks berspasi pecah per kata/frasa.
     */
    public function toTiles(): array
    {
        $text = trim((string) $this->sentence_text);
        if ($text === '') {
            return [];
        }

        if ($this->delimiter === 'pipe' && str_contains($text, '|')) {
            $parts = array_map('trim', explode('|', $text));
            return array_values(array_filter($parts, fn ($p) => $p !== ''));
        }

        $hasWhitespace = (bool) preg_match('/\s/u', $text);
        $hasCjk = (bool) preg_match('/[\x{4E00}-\x{9FFF}\x{3040}-\x{30FF}\x{AC00}-\x{D7AF}]/u', $text);

        if (!$hasWhitespace && $hasCjk) {
            $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
            return array_values(array_filter($chars, fn ($c) => trim($c) !== ''));
        }

        $parts = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        return array_values($parts ?: []);
    }
}