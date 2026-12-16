<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherSurvey extends Model
{
    use HasFactory;

    protected $fillable = [
        'teacher_id',
        'schedule_id',
        'meeting_number',
        'meeting_title',
        'meeting_date',
        'branch_name',
        'language',
        'respondent_hash',
        'rating_clarity',
        'rating_interaction',
        'rating_punctuality',
        'average_score',
        'notes',
    ];

    protected $casts = [
        'meeting_date' => 'date',
        'meeting_number' => 'integer',
        'rating_clarity' => 'integer',
        'rating_interaction' => 'integer',
        'rating_punctuality' => 'integer',
        'average_score' => 'float',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
