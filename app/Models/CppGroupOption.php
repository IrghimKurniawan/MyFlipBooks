<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CppGroupOption extends Model
{
    protected $fillable = [
        'category',
        'name',
    ];

    public const CATEGORIES = [
        'branch' => 'Cabang',
        'class_type' => 'Jenis Kelas',
    ];
}