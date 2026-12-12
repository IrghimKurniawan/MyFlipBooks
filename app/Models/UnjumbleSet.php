<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnjumbleSet extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'language',
        'level',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function levels(): array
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

    public function sentences(): HasMany
    {
        return $this->hasMany(UnjumbleSentence::class)->orderBy('sort_order')->orderBy('id');
    }
}