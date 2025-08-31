<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Discount extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'item_type',
        'product_id',
        'package_id',
        'hashtags',
        'discount_type',
        'discount_value',
        'timing_type',
        'start_at',
        'end_at',
        'available_quantity',
        'used_quantity',
        'is_active',
        'auto_deactivate'
    ];

    protected $casts = [
        'hashtags' => 'array',
        'discount_value' => 'decimal:2',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'is_active' => 'boolean',
        'auto_deactivate' => 'boolean',
    ];

    protected $attributes = [
        'is_active' => true,
        'auto_deactivate' => false,
        'used_quantity' => 0,
    ];

    protected $appends = [
        'status',
        'remaining_quantity',
        'usage_stats'
    ];

    // العلاقات
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function usages(): HasMany
    {
        return $this->hasMany(DiscountUsage::class);
    }

    public function countryValues()
    {
        return $this->hasMany(DiscountCountryValue::class);
    }

    /**
     * إرجاع قيمة الخصم ونوعه لدولة معينة (أو القيمة الافتراضية)
     */
    public function getCountryDiscountValue(string $countryCode): array
    {
        $countryValue = $this->countryValues()->where('country_code', $countryCode)->first();
        if ($countryValue) {
            return [
                'discount_type' => $countryValue->discount_type,
                'discount_value' => $countryValue->discount_value,
            ];
        }
        return [
            'discount_type' => $this->discount_type,
            'discount_value' => $this->discount_value,
        ];
    }

    // Accessor للحصول على العنصر المرتبط (منتج أو باقة)
    public function getItemAttribute()
    {
        if ($this->item_type === 'product') {
            return $this->product;
        }
        
        return $this->package;
    }

    // Scopes للاستعلامات
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForProduct($query, $productId)
    {
        return $query->where('item_type', 'product')->where('product_id', $productId);
    }

    public function scopeForPackage($query, $packageId)
    {
        return $query->where('item_type', 'package')->where('package_id', $packageId);
    }

    public function scopeForItem($query, $itemType, $itemId)
    {
        if ($itemType === 'product') {
            return $query->forProduct($itemId);
        }
        
        return $query->forPackage($itemId);
    }

    public function scopeValidNow($query)
    {
        $now = Carbon::now();
        return $query->where('is_active', true)
                    ->where(function($q) use ($now) {
                        $q->where('timing_type', 'permanent')
                          ->orWhere(function($q2) use ($now) {
                              $q2->where('timing_type', 'scheduled')
                                 ->where('start_at', '<=', $now)
                                 ->where('end_at', '>=', $now);
                          });
                    });
    }

    // Accessors
    public function getStatusAttribute(): string
    {
        if (!$this->is_active) {
            return 'inactive';
        }

        if ($this->timing_type === 'scheduled') {
            $now = Carbon::now();
            if ($now->isBefore($this->start_at)) {
                return 'scheduled';
            }
            if ($now->isAfter($this->end_at)) {
                return 'expired';
            }
        }

        if ($this->available_quantity && $this->used_quantity >= $this->available_quantity) {
            return 'depleted';
        }

        return 'active';
    }

    public function getRemainingQuantityAttribute(): ?int
    {
        if (!$this->available_quantity) {
            return null;
        }
        return max(0, $this->available_quantity - $this->used_quantity);
    }

    public function getUsageStatsAttribute(): array
    {
        return [
            'total_uses' => $this->usages()->count(),
            'total_clients' => $this->usages()->distinct('client_id')->count(),
            'total_quantity_used' => $this->used_quantity,
            'total_discount_amount' => $this->usages()->sum('discount_amount')
        ];
    }

    // وظائف مساعدة
    public function isValid(): bool
    {
        return $this->status === 'active';
    }

    public function canBeUsed(?int $requestedQuantity = null): bool
    {
        if (!$this->isValid()) {
            return false;
        }

        if ($requestedQuantity && $this->available_quantity) {
            return $this->remaining_quantity >= $requestedQuantity;
        }

        return true;
    }

    public function calculateDiscountAmount(float $originalPrice, int $quantity = 1, ?string $countryCode = null): float
    {
        $totalPrice = $originalPrice * $quantity;
        $discountType = $this->discount_type;
        $discountValue = $this->discount_value;
        if ($countryCode) {
            $country = $this->getCountryDiscountValue($countryCode);
            $discountType = $country['discount_type'];
            $discountValue = $country['discount_value'];
        }
        if ($discountType === 'percentage') {
            return ($totalPrice * $discountValue) / 100;
        }
        return $discountValue * $quantity;
    }

    public function applyToItem(int $quantity = 1, string $currency = 'sar', ?string $countryCode = null): array
    {
        if (!$this->canBeUsed($quantity)) {
            throw new \Exception('هذا العرض غير متاح حالياً');
        }
        $originalPrice = $this->getItemPrice($currency);
        $discountType = $this->discount_type;
        $discountValue = $this->discount_value;
        if ($countryCode) {
            $country = $this->getCountryDiscountValue($countryCode);
            $discountType = $country['discount_type'];
            $discountValue = $country['discount_value'];
        }
        $discountAmount = $this->calculateDiscountAmount($originalPrice, $quantity, $countryCode);
        $finalPrice = max(0, ($originalPrice * $quantity) - $discountAmount);
        return [
            'item_type' => $this->item_type,
            'item_id' => $this->item_type === 'product' ? $this->product_id : $this->package_id,
            'currency' => $currency,
            'country_code' => $countryCode,
            'original_price' => $originalPrice,
            'quantity' => $quantity,
            'total_original_price' => $originalPrice * $quantity,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'discount_amount' => $discountAmount,
            'final_price' => $finalPrice,
            'discount_percentage' => ($originalPrice * $quantity) > 0 ? ($discountAmount / ($originalPrice * $quantity)) * 100 : 0
        ];
    }

    // For backward compatibility
    public function applyToProduct(int $quantity = 1): array
    {
        return $this->applyToItem($quantity);
    }

    // Helper method to get item price in specific currency
    private function getItemPrice(string $currency = 'sar'): float
    {
        if ($this->item_type === 'product') {
            $prices = $this->product->prices;
        } else {
            $prices = $this->package->prices;
        }

        return $prices[$currency]['price'] ?? 0;
    }

    public function recordUsage(int $clientId, int $orderId, int $quantity, string $currency = 'sar'): DiscountUsage
    {
        $itemPrice = $this->getItemPrice($currency);
        $discountAmount = $this->calculateDiscountAmount($itemPrice, $quantity);
        
        // تحديث الكمية المستخدمة
        $this->increment('used_quantity', $quantity);
        
        // إذا تم استنفاد الكمية وكان الإيقاف التلقائي مفعل
        if ($this->auto_deactivate && $this->available_quantity && $this->used_quantity >= $this->available_quantity) {
            $this->update(['is_active' => false]);
        }

        return $this->usages()->create([
            'client_id' => $clientId,
            'order_id' => $orderId,
            'quantity_used' => $quantity,
            'discount_amount' => $discountAmount
        ]);
    }

    // وظائف إدارية
    public function activate(): bool
    {
        return $this->update(['is_active' => true]);
    }

    public function deactivate(): bool
    {
        return $this->update(['is_active' => false]);
    }

    public function extendExpiration(Carbon $newEndDate): bool
    {
        if ($this->timing_type === 'scheduled') {
            return $this->update(['end_at' => $newEndDate]);
        }
        return false;
    }

    // البحث بالهاشتاغ
    public function scopeWithHashtag($query, string $hashtag)
    {
        return $query->whereJsonContains('hashtags', $hashtag);
    }
}
