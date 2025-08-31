<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Package extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'total_price',
        'price_usd',
        'price_omr',
        'price_bhd',
        'price_kwd',
        'price_qar',
        'price_aed',
        'price_sar',
        'product_category_id',
        'is_active',
        'main_image',
        'secondary_images'
    ];

    protected $casts = [
        'total_price' => 'decimal:2',
        'price_usd' => 'decimal:2',
        'price_omr' => 'decimal:2',
        'price_bhd' => 'decimal:2',
        'price_kwd' => 'decimal:2',
        'price_qar' => 'decimal:2',
        'price_aed' => 'decimal:2',
        'price_sar' => 'decimal:2',
        'is_active' => 'boolean',
        'secondary_images' => 'array'
    ];

    protected $with = ['products'];

    protected $appends = [
        'calculated_price',
        'main_image_url',
        'secondary_image_urls',
        'prices'
    ];

    public function products()
    {
        return $this->belongsToMany(Product::class, 'package_products')
                    ->withPivot('quantity')
                    ->withTimestamps();
    }

    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function reviews()
    {
        return $this->hasMany(PackageReview::class);
    }

    public function activeReviews()
    {
        return $this->hasMany(PackageReview::class)->where('is_active', true);
    }

    public function discounts()
    {
        return $this->hasMany(Discount::class, 'package_id')->where('item_type', 'package');
    }

    public function validDiscounts()
    {
        return $this->hasMany(Discount::class, 'package_id')
                    ->where('item_type', 'package')
                    ->validNow();
    }

    public function getCalculatedPriceAttribute()
    {
        return $this->products->sum(function ($product) {
            $price = $product->discount_price ?? $product->price;
            return $price * $product->pivot->quantity;
        });
    }

    public function getMainImageUrlAttribute()
    {
        if (!$this->main_image) {
            return null;
        }
        return url('storage/' . $this->main_image);
    }

    public function getSecondaryImageUrlsAttribute()
    {
        if (!$this->secondary_images) {
            return [];
        }
        return array_map(function($image) {
            return url('storage/' . $image);
        }, $this->secondary_images);
    }

    /**
     * Get all prices in different currencies
     */
    public function getPricesAttribute(): array
    {
        return [
            'usd' => [
                'currency' => 'USD',
                'symbol' => '$',
                'price' => $this->price_usd
            ],
            'omr' => [
                'currency' => 'OMR',
                'symbol' => 'ر.ع',
                'price' => $this->price_omr
            ],
            'bhd' => [
                'currency' => 'BHD',
                'symbol' => 'د.ب',
                'price' => $this->price_bhd
            ],
            'kwd' => [
                'currency' => 'KWD',
                'symbol' => 'د.ك',
                'price' => $this->price_kwd
            ],
            'qar' => [
                'currency' => 'QAR',
                'symbol' => 'ر.ق',
                'price' => $this->price_qar
            ],
            'aed' => [
                'currency' => 'AED',
                'symbol' => 'د.إ',
                'price' => $this->price_aed
            ],
            'sar' => [
                'currency' => 'SAR',
                'symbol' => 'ر.س',
                'price' => $this->price_sar
            ]
        ];
    }
} 