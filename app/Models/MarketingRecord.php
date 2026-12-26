<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MarketingRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'record_type',
        'marketing_role',
        'created_by',
        'full_name',
        'first_name',
        'last_name',
        'gender',
        'phone',
        'whatsapp_number',
        'email',
        'address',
        'city',
        'post_code',
        'birth_date',
        'place_of_birth',
        'national_id',
        'activate_parent_account',
        'known_from',
        'purpose_of_study',
        'why_choose_kukche',
        'any_basics',
        'age',
        'learning_mode',
        'class_tier',
        'registration_date',
        'institution_name',
        'language_1',
        'program_1',
        'speed_1',
        'package_type_1',
        'registered_branch_1',
        'level',
        'start_date',
        'schedule',
        'source_information',
        'religion',
        'parent_name',
        'parent_number',
        'branch',
        'language_program',
        'platform_source',
        'organization_name',
        'participant_count',
        'event_date',
        'status',
        'is_closing',
        'closing_amount',
        'survey_rating',
        'notes',
        'study_consultant_id',
        'teacher_id',
        'coursebook_id',
        'duration_minutes',
        'total_lessons',
        'point',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'registration_date' => 'date',
        'start_date' => 'date',
        'event_date' => 'date',
        'activate_parent_account' => 'boolean',
        'is_closing' => 'boolean',
        'closing_amount' => 'decimal:2',
        'survey_rating' => 'integer',
        'participant_count' => 'integer',
        'age' => 'integer',
        'duration_minutes' => 'integer',
        'total_lessons' => 'integer',
        'point' => 'integer',
    ];
    public function studyConsultant()
    {
        return $this->belongsTo(
            User::class,
            'study_consultant_id'
        )->withTrashed();
    }

    public function teacher()
    {
        return $this->belongsTo(
            User::class,
            'teacher_id'
        )->withTrashed();
    }

    public function coursebook()
    {
        return $this->belongsTo(
            CppBookStock::class,
            'coursebook_id'
        );
    }
}