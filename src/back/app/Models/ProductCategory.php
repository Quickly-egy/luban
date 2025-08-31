<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'image',
    ];

    protected $hidden = [
        'image',
    ];

    protected $appends = [
        'image_url',
        'products_count',
    ];

    // علاقة مع المنتجات
    public function products()
    {
        return $this->hasMany(Product::class, 'category_id');
    }

    // علاقة مع المنتجات المتاحة فقط
    public function availableProducts()
    {
        return $this->hasMany(Product::class, 'category_id')->where('is_available', true);
    }

    public function getImageUrlAttribute()
    {
        if ($this->image) {
            return url('storage/' . $this->image);
        }
        return null;
    }

    // Accessor لعدد المنتجات
    public function getProductsCountAttribute()
    {
        return $this->products()->count();
    }

    // Accessor لعدد المنتجات المتاحة
    public function getAvailableProductsCountAttribute()
    {
        return $this->availableProducts()->count();
    }
}
