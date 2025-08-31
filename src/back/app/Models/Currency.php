<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'symbol',
        'exchange_rate',
        'is_active',
        'is_default'
    ];

    protected $casts = [
        'exchange_rate' => 'decimal:4',
        'is_active' => 'boolean',
        'is_default' => 'boolean'
    ];

    protected $appends = [
        'formatted_rate'
    ];

    // Accessors
    public function getFormattedRateAttribute(): string
    {
        return number_format($this->exchange_rate, 4) . ' ريال';
    }

    // Scopes للاستعلامات
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    public function scopeByCode($query, $code)
    {
        return $query->where('code', strtoupper($code));
    }

    // وظائف مساعدة
    public static function getDefaultCurrency(): ?self
    {
        return static::default()->first();
    }

    public static function getActiveCurrencies()
    {
        return static::active()->orderBy('name')->get();
    }

    public static function convertToRiyal($amount, $fromCurrencyCode): float
    {
        $currency = static::byCode($fromCurrencyCode)->first();
        
        if (!$currency) {
            throw new \Exception('العملة غير موجودة');
        }

        return $amount * $currency->exchange_rate;
    }

    public static function convertFromRiyal($amount, $toCurrencyCode): float
    {
        $currency = static::byCode($toCurrencyCode)->first();
        
        if (!$currency) {
            throw new \Exception('العملة غير موجودة');
        }

        return $amount / $currency->exchange_rate;
    }

    public static function convertBetweenCurrencies($amount, $fromCurrencyCode, $toCurrencyCode): float
    {
        // تحويل إلى ريال أولاً
        $riyalAmount = static::convertToRiyal($amount, $fromCurrencyCode);
        
        // تحويل من ريال إلى العملة المطلوبة
        return static::convertFromRiyal($riyalAmount, $toCurrencyCode);
    }

    public function activate(): bool
    {
        return $this->update(['is_active' => true]);
    }

    public function deactivate(): bool
    {
        return $this->update(['is_active' => false]);
    }

    public function setAsDefault(): bool
    {
        // إلغاء العملة الافتراضية الحالية
        static::where('is_default', true)->update(['is_default' => false]);
        
        // جعل هذه العملة هي الافتراضية
        return $this->update(['is_default' => true, 'is_active' => true]);
    }

    public function updateExchangeRate(float $newRate): bool
    {
        return $this->update(['exchange_rate' => $newRate]);
    }

    // تنسيق المبلغ بالعملة
    public function formatAmount(float $amount): string
    {
        return $this->symbol . ' ' . number_format($amount, 2);
    }

    // التحقق من صحة رمز العملة
    public static function isValidCurrencyCode(string $code): bool
    {
        return static::byCode($code)->exists();
    }

    // البحث بالاسم أو الرمز
    public static function search($term)
    {
        return static::where('name', 'like', "%{$term}%")
                     ->orWhere('code', 'like', "%{$term}%")
                     ->orWhere('symbol', 'like', "%{$term}%")
                     ->get();
    }

    // التأكد من وجود عملة افتراضية عند الحذف
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($currency) {
            // إذا لم تكن هناك عملة افتراضية، اجعل هذه العملة افتراضية
            if (!static::where('is_default', true)->exists()) {
                $currency->is_default = true;
                $currency->is_active = true;
            }
        });

        static::deleting(function ($currency) {
            // منع حذف العملة الافتراضية إذا كانت الوحيدة
            if ($currency->is_default && static::count() === 1) {
                throw new \Exception('لا يمكن حذف العملة الافتراضية الوحيدة');
            }
            
            // إذا تم حذف العملة الافتراضية، اجعل أول عملة نشطة افتراضية
            if ($currency->is_default) {
                $nextCurrency = static::where('id', '!=', $currency->id)
                                      ->where('is_active', true)
                                      ->first();
                if ($nextCurrency) {
                    $nextCurrency->update(['is_default' => true]);
                }
            }
        });
    }
}
