<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'package_id',
        'quantity',
        'unit_price',
        'total_price'
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'total_price' => 'decimal:2'
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class)->withTrashed();
    }

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($orderPackage) {
            $orderPackage->total_price = $orderPackage->quantity * $orderPackage->unit_price;
        });
    }
}