<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuizQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'quiz_id',
        'question',
        'points',
        'time_limit',
        'position',
        'type',
        'answer_guide',
    ];

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }

    public function options()
    {
        return $this->hasMany(
            QuizOption::class,
            'question_id'
        )->orderBy('position');
    }
    public function isEssay(): bool
    {
        return $this->type === 'essay';
    }
    public function isMultipleChoice(): bool
    {
        return $this->type === 'multiple_choice';
    }
}
