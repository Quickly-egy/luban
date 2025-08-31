<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseDamage extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'warehouse_id',
        'quantity',
        'reason',
        'notes',
        'unit_cost',
        'total_loss',
        'damage_date',
        'reported_by',
        'status'
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_cost' => 'decimal:2',
        'total_loss' => 'decimal:2',
        'damage_date' => 'date',
    ];

    protected $appends = [
        'formatted_total_loss',
        'formatted_unit_cost'
    ];

    // Relationships
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reported_by');
    }

    public function warehouseProduct(): BelongsTo
    {
        return $this->belongsTo(WarehouseProduct::class, 'product_id', 'product_id')
                    ->where('warehouse_id', $this->warehouse_id);
    }

    // Accessors
    public function getFormattedTotalLossAttribute(): string
    {
        return number_format($this->total_loss, 2);
    }

    public function getFormattedUnitCostAttribute(): string
    {
        return number_format($this->unit_cost, 2);
    }

    // Boot method to handle automatic calculations
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($damage) {
            // Calculate unit cost and total loss if not provided
            if (!$damage->unit_cost && $damage->product) {
                $damage->unit_cost = $damage->product->purchase_cost;
            }
            
            if (!$damage->total_loss && $damage->unit_cost && $damage->quantity) {
                $damage->total_loss = $damage->unit_cost * $damage->quantity;
            }
        });

        static::created(function ($damage) {
            // Update warehouse product quantity when damage is confirmed
            if ($damage->status === 'confirmed') {
                $damage->updateWarehouseQuantity();
            }
        });

        static::updated(function ($damage) {
            // Update warehouse product quantity when status changes to confirmed
            if ($damage->isDirty('status') && $damage->status === 'confirmed') {
                $damage->updateWarehouseQuantity();
            }
        });
    }

    // Methods
    public function updateWarehouseQuantity()
    {
        $warehouseProduct = WarehouseProduct::where('warehouse_id', $this->warehouse_id)
                                          ->where('product_id', $this->product_id)
                                          ->first();

        if ($warehouseProduct) {
            $newQuantity = $warehouseProduct->quantity - $this->quantity;
            $warehouseProduct->update(['quantity' => max(0, $newQuantity)]);
        }
    }

    public function confirm()
    {
        $this->update(['status' => 'confirmed']);
        $this->updateWarehouseQuantity();
    }

    public function reject()
    {
        $this->update(['status' => 'rejected']);
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    public function scopeForWarehouse($query, $warehouseId)
    {
        return $query->where('warehouse_id', $warehouseId);
    }

    public function scopeForProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('damage_date', [$startDate, $endDate]);
    }
} 