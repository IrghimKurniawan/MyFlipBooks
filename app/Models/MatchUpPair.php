<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MatchUpPair extends Model
{
    use HasFactory;

    protected $fillable = [
        'match_up_set_id',
        'left_text',
        'left_subtext',
        'left_image',
        'right_text',
        'right_subtext',
        'right_image',
        'sort_order',
    ];

    public function set(): BelongsTo
    {
        return $this->belongsTo(MatchUpSet::class, 'match_up_set_id');
    }

    public function getLeftImageUrlAttribute(): ?string
    {
        return $this->left_image ? Storage::disk('public')->url($this->left_image) : null;
    }

    public function getRightImageUrlAttribute(): ?string
    {
        return $this->right_image ? Storage::disk('public')->url($this->right_image) : null;
    }
}
