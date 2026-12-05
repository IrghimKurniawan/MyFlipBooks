<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Grade extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'teacher_id',
        'title',
        'type',
        'score',
    ];

    protected $casts = [
        'score' => 'decimal:2',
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
