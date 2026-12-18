<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CppGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'branch',
        'language',
        'class_type',
        'start_date',
        'teacher_id',
        'student_id',
        'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
    ];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}