<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class CppBookStock extends Model
{
    use HasFactory;

    protected $fillable = [
        'cpp_book_isbn_id',
        'book_id',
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
        'book_id' => 'integer',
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

    public function linkedEbook(): ?object
    {
        if (! $this->book_id) {
            return null;
        }

        return DB::table('books')
            ->where('id', $this->book_id)
            ->first();
    }
}