<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'low_stock_threshold',
        'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'low_stock_threshold' => 'integer'
    ];
} 