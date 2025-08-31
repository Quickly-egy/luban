<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;
use Illuminate\Support\Str;

class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
        'scope',
        'product_id',
        'discount_type',
        'discount_value',
        'minimum_order_amount',
        'maximum_discount_amount',
        'usage_limit',
        'usage_count',
        'usage_limit_per_client',
        'starts_at',
        'expires_at',
        'is_active'
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'minimum_order_amount' => 'decimal:2',
        'maximum_discount_amount' => 'decimal:2',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected $attributes = [
        'is_active' => true,
        'usage_count' => 0,
    ];

    protected $appends = [
        'status',
        'remaining_uses',
        'usage_stats'
    ];

    // Generate unique coupon code automatically
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($coupon) {
            if (!$coupon->code) {
                do {
                    $coupon->code = strtoupper(Str::random(8));
                } while (static::where('code', $coupon->code)->exists());
            }
        });
    }

    // العلاقات
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    // Scopes للاستعلامات
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeValidNow($query)
    {
        $now = Carbon::now();
        return $query->where('is_active', true)
                    ->where(function($q) use ($now) {
                        $q->whereNull('starts_at')
                          ->orWhere('starts_at', '<=', $now);
                    })
                    ->where(function($q) use ($now) {
                        $q->whereNull('expires_at')
                          ->orWhere('expires_at', '>=', $now);
                    });
    }

    public function scopeByCode($query, string $code)
    {
        return $query->where('code', strtoupper($code));
    }

    // Accessors
    public function getStatusAttribute(): string
    {
        if (!$this->is_active) {
            return 'inactive';
        }

        $now = Carbon::now();
        
        if ($this->starts_at && $now->isBefore($this->starts_at)) {
            return 'not_started';
        }
        
        if ($this->expires_at && $now->isAfter($this->expires_at)) {
            return 'expired';
        }

        if ($this->usage_limit && $this->usage_count >= $this->usage_limit) {
            return 'depleted';
        }

        return 'active';
    }

    public function getRemainingUsesAttribute(): ?int
    {
        if (!$this->usage_limit) {
            return null;
        }
        return max(0, $this->usage_limit - $this->usage_count);
    }

    public function getUsageStatsAttribute(): array
    {
        return [
            'total_uses' => $this->usage_count,
            'total_clients' => $this->usages()->distinct('client_id')->count(),
            'total_discount_amount' => $this->usages()->sum('discount_amount'),
            'average_order_value' => $this->usages()->avg('order_amount') ?? 0
        ];
    }

    // وظائف مساعدة
    public function isValid(): bool
    {
        return $this->status === 'active';
    }

    public function canBeUsedBy(int $clientId, float $orderAmount = 0): array
    {
        $result = ['valid' => false, 'message' => ''];

        if (!$this->isValid()) {
            $result['message'] = 'الكوبون غير صالح أو منتهي الصلاحية';
            return $result;
        }

        // التحقق من الحد الأدنى لقيمة الطلب
        if ($this->minimum_order_amount && $orderAmount < $this->minimum_order_amount) {
            $result['message'] = "الحد الأدنى لقيمة الطلب هو {$this->minimum_order_amount} جنيه";
            return $result;
        }

        // التحقق من عدد مرات الاستخدام للعميل
        if ($this->usage_limit_per_client) {
            $clientUsageCount = $this->usages()->where('client_id', $clientId)->count();
            if ($clientUsageCount >= $this->usage_limit_per_client) {
                $result['message'] = 'لقد تجاوزت الحد المسموح لاستخدام هذا الكوبون';
                return $result;
            }
        }

        $result['valid'] = true;
        $result['message'] = 'الكوبون صالح للاستخدام';
        return $result;
    }

    public function calculateDiscount(float $orderAmount, ?int $productId = null): array
    {
        // التحقق من نطاق الكوبون
        if ($this->scope === 'specific_product' && $this->product_id !== $productId) {
            throw new \Exception('هذا الكوبون صالح فقط للمنتج المحدد');
        }

        $discountAmount = 0;

        if ($this->discount_type === 'percentage') {
            $discountAmount = ($orderAmount * $this->discount_value) / 100;
        } else {
            $discountAmount = $this->discount_value;
        }

        // تطبيق الحد الأقصى للخصم إن وجد
        if ($this->maximum_discount_amount && $discountAmount > $this->maximum_discount_amount) {
            $discountAmount = $this->maximum_discount_amount;
        }

        $finalAmount = max(0, $orderAmount - $discountAmount);

        return [
            'order_amount' => $orderAmount,
            'discount_amount' => $discountAmount,
            'final_amount' => $finalAmount,
            'discount_percentage' => ($discountAmount / $orderAmount) * 100
        ];
    }

    public function apply(int $clientId, int $orderId, float $orderAmount, ?int $productId = null): CouponUsage
    {
        // التحقق من صلاحية الاستخدام
        $validation = $this->canBeUsedBy($clientId, $orderAmount);
        if (!$validation['valid']) {
            throw new \Exception($validation['message']);
        }

        // حساب الخصم
        $discountData = $this->calculateDiscount($orderAmount, $productId);

        // تحديث عداد الاستخدام
        $this->increment('usage_count');

        // تسجيل الاستخدام
        return $this->usages()->create([
            'client_id' => $clientId,
            'order_id' => $orderId,
            'order_amount' => $orderAmount,
            'discount_amount' => $discountData['discount_amount'],
            'final_amount' => $discountData['final_amount']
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

    public function extendExpiration(Carbon $newExpiration): bool
    {
        return $this->update(['expires_at' => $newExpiration]);
    }

    public function increaseUsageLimit(int $additionalUses): bool
    {
        if ($this->usage_limit) {
            return $this->update(['usage_limit' => $this->usage_limit + $additionalUses]);
        }
        return $this->update(['usage_limit' => $additionalUses]);
    }

    // Generate new unique code
    public function regenerateCode(): string
    {
        do {
            $newCode = strtoupper(Str::random(8));
        } while (static::where('code', $newCode)->where('id', '!=', $this->id)->exists());
        
        $this->update(['code' => $newCode]);
        return $newCode;
    }
}
