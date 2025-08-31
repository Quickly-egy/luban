<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'client_id',
        'client_address_id',
        'total_amount',
        'shipping_cost',
        'fees',
        'final_amount',
        'currency',
        'payment_method',
        'status',
        'notes',
        'myfatoorah_payment_url',
        'myfatoorah_invoice_id'
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'fees' => 'decimal:2',
        'final_amount' => 'decimal:2',
    ];

    // علاقة مع العميل
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    // علاقة مع عنوان العميل
    public function clientAddress(): BelongsTo
    {
        return $this->belongsTo(ClientAddress::class);
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    // علاقة مع عناصر الطلب (المنتجات)
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    // علاقة مع باقات الطلب
    public function orderPackages(): HasMany
    {
        return $this->hasMany(OrderPackage::class);
    }

    // علاقة مع المنتجات عبر OrderItems
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'order_items')
                    ->withPivot('quantity', 'unit_price', 'total_price')
                    ->withTimestamps();
    }

    // علاقة مع الباقات عبر OrderPackages
    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(Package::class, 'order_packages')
                    ->withPivot('quantity', 'unit_price', 'total_price')
                    ->withTimestamps();
    }

    // علاقة مع استخدامات الكوبونات
    public function couponUsages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    // علاقة مع استخدامات الخصومات
    public function discountUsages(): HasMany
    {
        return $this->hasMany(DiscountUsage::class);
    }

    // علاقة مع ملاحظات الإدمن
    public function adminNotes(): HasMany
    {
        return $this->hasMany(OrderAdminNote::class);
    }

    // ملاحظات الإدمن الداخلية فقط
    public function internalAdminNotes(): HasMany
    {
        return $this->hasMany(OrderAdminNote::class)->where('visibility', 'internal');
    }

    // ملاحظات الإدمن المرئية للعميل
    public function clientVisibleAdminNotes(): HasMany
    {
        return $this->hasMany(OrderAdminNote::class)->where('visibility', 'client_visible');
    }

    // توليد رقم الطلب تلقائياً
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($order) {
            if (!$order->order_number) {
                $order->order_number = static::generateOrderNumber();
            }
        });
    }

    // توليد رقم طلب فريد
    public static function generateOrderNumber(): string
    {
        $prefix = 'ORD';
        $date = now()->format('ymd');
        $lastOrder = static::where('order_number', 'like', $prefix . $date . '%')
            ->orderBy('order_number', 'desc')
            ->first();

        if ($lastOrder) {
            $sequence = (int)substr($lastOrder->order_number, -4) + 1;
        } else {
            $sequence = 1;
        }

        return $prefix . $date . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * الحصول على جميع الحالات الداخلية المتاحة
     */
    public static function getInternalStatuses(): array
    {
        return [
            'preparing' => 'قيد التجهيز',
            'shipped' => 'تم الشحن',
            'completed' => 'مكتمل',
            'cancelled' => 'ملغي'
        ];
    }

    /**
     * الحصول على تسمية الحالة الداخلية
     */
    public function getInternalStatusLabelAttribute(): string
    {
        $statuses = static::getInternalStatuses();
        return $statuses[$this->internal_status] ?? $this->internal_status;
    }

    /**
     * نطاقات الاستعلام للحالة الداخلية
     */
    public function scopeByInternalStatus($query, $status)
    {
        return $query->where('internal_status', $status);
    }

    public function scopePreparing($query)
    {
        return $query->where('internal_status', 'preparing');
    }

    public function scopeShipped($query)
    {
        return $query->where('internal_status', 'shipped');
    }

    public function scopeCompleted($query)
    {
        return $query->where('internal_status', 'completed');
    }

    public function scopeCancelled($query)
    {
        return $query->where('internal_status', 'cancelled');
    }

    /**
     * التحقق من الحالة الداخلية
     */
    public function isPreparing(): bool
    {
        return $this->internal_status === 'preparing';
    }

    public function isShipped(): bool
    {
        return $this->internal_status === 'shipped';
    }

    public function isCompleted(): bool
    {
        return $this->internal_status === 'completed';
    }

    public function isCancelled(): bool
    {
        return $this->internal_status === 'cancelled';
    }

    /**
     * علاقة مع الفواتير الخارجية
     */
    public function externalBills(): HasMany
    {
        return $this->hasMany(ExternalBill::class);
    }
} 