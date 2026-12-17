<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CppBookStock extends Model
{
    use HasFactory;
    protected $fillable = [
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
        'minimum_stock' => 'integer',
        'opening_stock' => 'integer',
        'stock_in' => 'integer',
        'stock_out' => 'integer',
        'ending_stock' => 'integer',
        'selling_price' => 'decimal:2',
        'total_selling_price' => 'decimal:2',
    ];
}
