<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Grade extends Model
{
    use HasFactory;

    public const SKILLS = [
        'score_listening' => ['label' => 'Menyimak', 'english' => 'Listening', 'note' => 'note_listening'],
        'score_reading' => ['label' => 'Membaca', 'english' => 'Reading', 'note' => 'note_reading'],
        'score_writing' => ['label' => 'Menulis', 'english' => 'Writing', 'note' => 'note_writing'],
        'score_speaking' => ['label' => 'Berbicara', 'english' => 'Speaking', 'note' => 'note_speaking'],
    ];

    protected $fillable = [
        'student_id',
        'teacher_id',
        'title',
        'type',
        'score',
        'score_listening',
        'score_reading',
        'score_writing',
        'score_speaking',
        'evaluation_date',
    ];

    protected $casts = [
        'score' => 'decimal:2',
        'score_listening' => 'decimal:2',
        'score_reading' => 'decimal:2',
        'score_writing' => 'decimal:2',
        'score_speaking' => 'decimal:2',
        'evaluation_date' => 'date',
    ];

    // Relasi peserta
    public function student()
    {
        return $this->belongsTo(
            User::class,
            'student_id'
        )->withTrashed();
    }

    // Relasi pengajar
    public function teacher()
    {
        return $this->belongsTo(
            User::class,
            'teacher_id'
        )->withTrashed();
    }
}
