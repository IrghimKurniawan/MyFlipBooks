<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = ['name', 'email', 'password', 'language'];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = ['password', 'remember_token'];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
        'access_expires_at' => 'datetime',
    ];
    public function books()
    {
        return $this->hasMany(Book::class);
    }
    public function isWrm(): bool
    {
        return $this->role === 'wrm';
    }

    public function isAa(): bool
    {
        return $this->role === 'aa';
    }
    public function isPrincecpp(): bool
    {
        return $this->role === 'princecpp';
    }
    public function isSpv(): bool
    {
        return $this->role === 'spv';
    }

    public function isPengajar(): bool
    {
        return $this->role === 'pengajar';
    }

    public function isMurid(): bool
    {
        return $this->role === 'murid';
    }
    public function hasActiveAccess(): bool
    {
        return $this->is_active
            && (
                $this->access_expires_at === null
                || $this->access_expires_at->isFuture()
            );
    }

    public function accessStatus(): string
    {
        if (!$this->is_active) {
            return 'inactive';
        }

        if (!$this->hasActiveAccess()) {
            return 'expired';
        }

        return 'active';
    }
    // Nilai sebagai murid
    public function receivedGrades()
    {
        return $this->hasMany(
            Grade::class,
            'student_id'
        );
    }

    // Penilaian sebagai pengajar
    public function teachingGrades()
    {
        return $this->hasMany(
            Grade::class,
            'teacher_id'
        );
    }
    public function quizzes()
    {
        return $this->hasMany(
            Quiz::class,
            'created_by'
        );
    }
    public function assignedStudents()
    {
        return $this->belongsToMany(
            User::class,
            'teacher_students',
            'teacher_id',
            'student_id'
        )
            ->withPivot('assigned_by')
            ->withTimestamps();
    }

    public function assignedTeachers()
    {
        return $this->belongsToMany(
            User::class,
            'teacher_students',
            'student_id',
            'teacher_id'
        )
            ->withPivot('assigned_by')
            ->withTimestamps();
    }

    public function isManagerMarketing(): bool
    {
        return $this->role === 'manager_marketing';
    }

    public function isMarketingSO(): bool
    {
        return $this->role === 'marketing_so';
    }

    public function isMarketingSC(): bool
    {
        return $this->role === 'marketing_sc';
    }

    public function isMarketingSosmed(): bool
    {
        return $this->role === 'marketing_sosmed';
    }

    public function isMarketing(): bool
    {
        return in_array($this->role, [
            'manager_marketing',
            'marketing_so',
            'marketing_sc',
            'marketing_sosmed',
        ], true);
    }
}
