<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CppActivityLog extends Model
{
    protected $fillable = [
        'actor_id',
        'actor_name',
        'module',
        'action',
        'subject_id',
        'subject_label',
        'old_values',
        'new_values',
        'source',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];
}