<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookAudioHotspot extends Model
{
    use HasFactory;

    protected $table = 'book_audio_hotspots';

    protected $fillable = [
        'book_id',
        'page_number',
        'title',
        'audio_path',
        'position_x',
        'position_y',
        'loop',
    ];

    protected $casts = [
        'page_number' => 'integer',
        'position_x' => 'float',
        'position_y' => 'float',
        'loop' => 'boolean',
    ];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }
}
