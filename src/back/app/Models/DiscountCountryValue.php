<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiscountCountryValue extends Model
{
    use HasFactory;

    protected $fillable = [
        'discount_id',
        'country_code',
        'discount_type',
        'discount_value',
    ];

    public function discount()
    {
        return $this->belongsTo(Discount::class);
    }
}
