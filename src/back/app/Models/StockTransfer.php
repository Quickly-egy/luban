<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransfer extends Model
{
    use HasFactory;

    protected $fillable = [
        'transfer_code',
        'product_id',
        'from_warehouse_id',
        'to_warehouse_id',
        'quantity',
        'transfer_type',
        'notes',
        'status',
        'transferred_at'
    ];

    protected $casts = [
        'quantity' => 'integer',
        'transferred_at' => 'datetime',
        'status' => 'string',
        'transfer_type' => 'string'
    ];

    protected $appends = [
        'status_text',
        'transfer_type_text'
    ];

    // Generate unique transfer code automatically
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($transfer) {
            if (!$transfer->transfer_code) {
                $transfer->transfer_code = 'TRF-' . date('Y') . date('m') . '-' . str_pad(static::count() + 1, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    // Relationships
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function fromWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    // Accessors
    public function getStatusTextAttribute(): string
    {
        return match($this->status) {
            'pending' => 'في الانتظار',
            'completed' => 'مكتمل',
            'cancelled' => 'ملغي',
            default => 'غير محدد'
        };
    }

    public function getTransferTypeTextAttribute(): string
    {
        return match($this->transfer_type) {
            'partial' => 'تحويل جزئي',
            'full' => 'تحويل كامل',
            default => 'غير محدد'
        };
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    public function scopeFromWarehouse($query, $warehouseId)
    {
        return $query->where('from_warehouse_id', $warehouseId);
    }

    public function scopeToWarehouse($query, $warehouseId)
    {
        return $query->where('to_warehouse_id', $warehouseId);
    }

    // Check if transfer can be cancelled
    public function canBeCancelled(): bool
    {
        return $this->status === 'pending';
    }

    // Check if transfer can be completed
    public function canBeCompleted(): bool
    {
        return $this->status === 'pending';
    }
}
