<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CppBookIsbn extends Model
{
    use HasFactory;

    protected $fillable = [
        'isbn',
        'code',
        'book_name',
        'minimum_stock',
        'type',
        'selling_price',
        'vendor',
        'created_by',
    ];

    protected $casts = [
        'minimum_stock' => 'integer',
        'selling_price' => 'decimal:2',
    ];

    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $cleaned = strtoupper((string) preg_replace('/[\s\-]+/u', '', trim($value)));

        return $cleaned === '' ? null : $cleaned;
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(CppBookStock::class, 'cpp_book_isbn_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}