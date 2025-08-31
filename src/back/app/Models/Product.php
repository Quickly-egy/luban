<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'sku',
        'description',
        'weight',
        'main_image',
        'secondary_images',
        'banner_image',
        'purchase_cost',
        'selling_price',
        'price_usd',
        'price_omr',
        'price_bhd',
        'price_kwd',
        'price_qar',
        'price_aed',
        'price_sar',
        'category_id',
        'label_id',
        'tax_id',
        'is_available'
    ];

    protected $casts = [
        'secondary_images' => 'array',
        'purchase_cost' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'profit_margin' => 'decimal:2',
        'is_available' => 'boolean',
        'price_usd' => 'decimal:2',
        'price_omr' => 'decimal:2',
        'price_bhd' => 'decimal:2',
        'price_kwd' => 'decimal:2',
        'price_qar' => 'decimal:2',
        'price_aed' => 'decimal:2',
        'price_sar' => 'decimal:2'
    ];

    protected $appends = [
        'main_image_url',
        'secondary_image_urls',
        'banner_image_url',
        'formatted_profit_margin',
        'profit_amount',
        'total_warehouse_quantity'
    ];

    // Calculate profit margin automatically
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($product) {
            if ($product->purchase_cost && $product->selling_price) {
                $profit = $product->selling_price - $product->purchase_cost;
                $product->profit_margin = ($profit / $product->purchase_cost) * 100;
            }
        });
    }

    // Relationships
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class);
    }

    public function label(): BelongsTo
    {
        return $this->belongsTo(Label::class);
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function activeReviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)->where('is_active', true);
    }

    public function discounts(): HasMany
    {
        return $this->hasMany(Discount::class);
    }

    public function activeDiscounts(): HasMany
    {
        return $this->hasMany(Discount::class)->where('is_active', true);
    }

    public function validDiscounts(): HasMany
    {
        return $this->discounts()->validNow();
    }

    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class);
    }

    public function activeCoupons(): HasMany
    {
        return $this->hasMany(Coupon::class)->where('is_active', true);
    }

    // علاقة مع المخازن
    public function warehouseProducts(): HasMany
    {
        return $this->hasMany(WarehouseProduct::class);
    }

    // علاقة مع توالف المخازن
    public function warehouseDamages(): HasMany
    {
        return $this->hasMany(WarehouseDamage::class);
    }

    public function packages()
    {
        return $this->belongsToMany(Package::class, 'package_products')
                    ->withPivot('quantity')
                    ->withTimestamps();
    }

    // Accessors
    public function getFormattedProfitMarginAttribute(): string
    {
        return number_format($this->profit_margin, 2) . '%';
    }

    // Get full URL for main image
    public function getMainImageUrlAttribute(): ?string
    {
        if (!$this->main_image) {
            return null;
        }
        return asset('storage/' . $this->main_image);
    }

    // Get full URLs for secondary images
    public function getSecondaryImageUrlsAttribute(): array
    {
        if (!$this->secondary_images || !is_array($this->secondary_images)) {
            return [];
        }
        
        return array_map(function($image) {
            return asset('storage/' . $image);
        }, $this->secondary_images);
    }

    // Get full URL for banner image
    public function getBannerImageUrlAttribute(): ?string
    {
        if (!$this->banner_image) {
            return null;
        }
        return asset('storage/' . $this->banner_image);
    }

    // Get profit amount (selling price - purchase cost)
    public function getProfitAmountAttribute(): float
    {
        return $this->selling_price - $this->purchase_cost;
    }

    // Get total quantity across all warehouses
    public function getTotalWarehouseQuantityAttribute(): int
    {
        return $this->warehouseProducts()->sum('quantity');
    }

    // Get total available quantity (excluding sold units)
    public function getTotalAvailableQuantityAttribute(): int
    {
        return $this->warehouseProducts()
                    ->selectRaw('SUM(quantity - sold_units) as available_total')
                    ->value('available_total') ?? 0;
    }

    // Check if product has main image
    public function hasMainImage(): bool
    {
        return !empty($this->main_image);
    }

    // Check if product has secondary images
    public function hasSecondaryImages(): bool
    {
        return !empty($this->secondary_images) && count($this->secondary_images) > 0;
    }

    // Check if product has banner image
    public function hasBannerImage(): bool
    {
        return !empty($this->banner_image);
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