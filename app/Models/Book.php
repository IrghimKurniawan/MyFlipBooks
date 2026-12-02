<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'folder_id',
        'title',
        'description',
        'original_file_path',
        'thumbnail_path',
        'total_pages',
        'file_size',
        'processing_status',
        'visibility',
        'allow_download',
    ];

    protected $hidden = [
        'password',
        'share_token',
    ];

    protected $cast = [
        'allow_download' => 'boolean',
        'shared_enabled' => 'boolean',
    ];

    // Relasi ke user
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relasi ke folder
    public function folder()
    {
        return $this->belongsTo(Folder::class);
    }

    // Relasi ke halaman buku
    public function pages()
    {
        return $this->hasMany(BookPage::class);
    }

    public function audioHotspots()
    {
        return $this->hasMany(BookAudioHotspot::class);
    }
    public function videoHotspots()
    {
        return $this->hasMany(BookVideoHotspot::class);
    }
}
