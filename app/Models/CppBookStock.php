<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CppBookStock extends Model
{
    use HasFactory;

    protected $fillable = [
        'cpp_book_isbn_id',
        'isbn',
        'code',
        'book_name',
        'minimum_stock',
        'type',
        'opening_stock',
        'stock_in',
        'stock_out',
        'selling_price',
        'vendor',
    ];

    protected $casts = [
        'cpp_book_isbn_id' => 'integer',
        'minimum_stock' => 'integer',
        'opening_stock' => 'integer',
        'stock_in' => 'integer',
        'stock_out' => 'integer',
        'ending_stock' => 'integer',
        'selling_price' => 'decimal:2',
        'total_selling_price' => 'decimal:2',
    ];

    public function isbnMaster(): BelongsTo
    {
        return $this->belongsTo(CppBookIsbn::class, 'cpp_book_isbn_id');
    }
}
