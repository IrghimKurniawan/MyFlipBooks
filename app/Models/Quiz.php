<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quiz extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'created_by',
        'title',
        'language',
        'description',
        'status',
        'is_shared',
    ];

    protected $casts = [
        'is_shared' => 'boolean',
    ];

    public function creator()
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        )->withTrashed();
    }

    public function questions()
    {
        return $this->hasMany(
            QuizQuestion::class
        )->orderBy('position');
    }
    public function getLanguageNameAttribute(): string
    {
        return config('quiz.languages', [])[$this->language]
        ??'belum dikategorikan';
    }
}
