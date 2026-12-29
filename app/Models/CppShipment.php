<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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
        'branch',
        'status',
        'stock_deducted',
        'skip_access_code',
        'skip_access_code_reason',
        'access_code_slip_printed_at',
        'access_code_packed_at',
        'courier',
        'tracking_number',
        'recipient_phone',
        'shipping_address',
        'shipped_at',
        'delivered_at',
        'notes',
        'created_by',
        'ebook_email_status',
        'ebook_email_sent_at',
        'ebook_email_sent_to',
    ];

    protected $casts = [
        'stock_deducted' => 'boolean',
        'skip_access_code' => 'boolean',
        'access_code_slip_printed_at' => 'datetime',
        'access_code_packed_at' => 'datetime',
        'shipped_at' => 'date',
        'delivered_at' => 'date',
        'ebook_email_sent_at' => 'datetime',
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

    public function linkedAccessCodes(): Collection
    {
        if (!$this->exists) {
            return collect();
        }

        return DB::table('book_access_codes')
            ->where('cpp_shipment_id', $this->id)
            ->orderBy('id')
            ->get();
    }

    public function hasAccessCode(): bool
    {
        if (!$this->exists) {
            return false;
        }

        return DB::table('book_access_codes')
            ->where('cpp_shipment_id', $this->id)
            ->exists();
    }

    public function isAccessCodeSatisfied(?bool $hasAccessCode = null): bool
    {
        return $this->skip_access_code || ($hasAccessCode ?? $this->hasAccessCode());
    }

    public function isSlipPrinted(): bool
    {
        return $this->access_code_slip_printed_at !== null;
    }

    public function isCodePacked(): bool
    {
        return $this->access_code_packed_at !== null;
    }
}
