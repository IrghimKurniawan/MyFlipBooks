<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FlashcardDeck extends Model
{
    use HasFactory;

    protected $fillable = [
        'created_by',
        'title',
        'language',
        'category',
        'description',
    ];

    public const LANGUAGES = [
        'Mandarin',
        'Jepang',
        'Korea',
        'Inggris',
        'Jerman',
        'Prancis',
        'Spanyol',
        'Rusia',
        'Arab',
        'Italia',
        'Belanda',
        'Indonesia (BIPA)',
    ];

    public const CATEGORIES = [
        'Tone / Minimal Pairs' => 'Tone / Minimal Pairs (Kepekaan Bunyi)',
        'Look-Alike' => 'Karakter / Huruf Mirip (Kepekaan Visual)',
        'Classifier / Satuan' => 'Klasifier / Satuan / Gender Kata',
        'Vocabulary' => 'Vocabulary / Kosakata',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cards(): HasMany
    {
        return $this->hasMany(Flashcard::class, 'deck_id')->orderBy('sort_order');
    }
}
