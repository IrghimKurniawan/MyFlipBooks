<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HomeworkSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'teacher_id',
        'title',
        'description',
        'file_path',
        'original_filename',
        'status',
        'feedback',
        'score',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'score' => 'decimal:2',
    ];

    protected $hidden = [
        'file_path',
    ];

    // Relasi murid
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

    // Status pemeriksaan
    public function isReviewed(): bool
    {
        return $this->status === 'reviewed';
    }
}
