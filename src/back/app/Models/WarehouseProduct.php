<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'warehouse_id',
        'product_id',
        'quantity',
        'sold_units'
    ];

    protected $casts = [
        'quantity' => 'integer',
        'sold_units' => 'integer'
    ];

    // Relationships
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    // Accessors
    public function getTotalValueAttribute(): float
    {
        return $this->quantity * $this->product->purchase_cost;
    }

    public function getTotalProfitAttribute(): float
    {
        return $this->quantity * $this->product->profit_amount;
    }

    public function getAvailableStockAttribute(): int
    {
        return $this->quantity - $this->sold_units;
    }

    // Scopes
    public function scopeForWarehouse($query, $warehouseId)
    {
        return $query->where('warehouse_id', $warehouseId);
    }

    public function scopeInStock($query)
    {
        return $query->where('quantity', '>', 0);
    }

    public function scopeAvailable($query)
    {
        return $query->whereRaw('quantity > sold_units');
    }
}
