<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CppShipmentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'cpp_shipment_id',
        'cpp_book_stock_id',
        'isbn',
        'book_name',
        'qty',
        'deducted_qty',
    ];

    protected $casts = [
        'cpp_shipment_id' => 'integer',
        'cpp_book_stock_id' => 'integer',
        'qty' => 'integer',
        'deducted_qty' => 'integer',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(CppShipment::class, 'cpp_shipment_id');
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(CppBookStock::class, 'cpp_book_stock_id');
    }
}
