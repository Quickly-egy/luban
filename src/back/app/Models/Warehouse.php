<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
    ];

    // Relationships
    public function warehouseProducts(): HasMany
    {
        return $this->hasMany(WarehouseProduct::class);
    }

    public function damages(): HasMany
    {
        return $this->hasMany(WarehouseDamage::class);
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'warehouse_products')
                    ->withPivot(['quantity', 'sold_units'])
                    ->withTimestamps();
    }
}
