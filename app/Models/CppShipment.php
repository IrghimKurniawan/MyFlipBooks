<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CppShipment extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PACKING = 'packing';

    public const STATUS_SHIPPING = 'shipping';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_PACKING => 'Packing',
        self::STATUS_SHIPPING => 'Pengiriman',
        self::STATUS_DELIVERED => 'Selesai / Sudah Sampai',
    ];

    // Status yang memotong stock_out pada tabel Stok Buku
    public const DEDUCT_STATUSES = [
        self::STATUS_PACKING,
        self::STATUS_SHIPPING,
        self::STATUS_DELIVERED,
    ];

    protected $fillable = [
        'shipment_code',
        'student_id',
        'status',
        'stock_deducted',
        'courier',
        'tracking_number',
        'recipient_phone',
        'shipping_address',
        'shipped_at',
        'delivered_at',
        'notes',
        'created_by',
        'student_id',
        'branch',
    ];

    protected $casts = [
        'stock_deducted' => 'boolean',
        'shipped_at' => 'date',
        'delivered_at' => 'date',
    ];

    public static function shouldDeductStock(string $status): bool
    {
        return in_array($status, self::DEDUCT_STATUSES, true);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CppShipmentItem::class, 'cpp_shipment_id');
    }
}
