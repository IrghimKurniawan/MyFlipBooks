<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookVideoHotspot extends Model
{
    use HasFactory;

    protected $table = 'book_video_hotspots';

    protected $fillable = [
        'book_id',
        'page_number',
        'title',
        'video_path',
        'position_x',
        'position_y',
        'size',
    ];

    protected $casts = [
        'page_number' => 'integer',
        'position_x' => 'float',
        'position_y' => 'float',
        'size' => 'integer',
    ];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }
}
