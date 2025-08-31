<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiscountUsage extends Model
{
    use HasFactory;

    protected $fillable = [
        'discount_id',
        'client_id',
        'order_id',
        'quantity_used',
        'discount_amount'
    ];

    protected $casts = [
        'discount_amount' => 'decimal:2',
    ];

    // العلاقات
    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    // Scopes للاستعلامات
    public function scopeByDiscount($query, $discountId)
    {
        return $query->where('discount_id', $discountId);
    }

    public function scopeByClient($query, $clientId)
    {
        return $query->where('client_id', $clientId);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }
}
