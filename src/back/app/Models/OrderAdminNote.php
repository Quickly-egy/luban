<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderAdminNote extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'admin_id',
        'note',
        'type',
        'visibility'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * علاقة مع الطلب
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * علاقة مع الإدمن
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    /**
     * نطاقات الاستعلام
     */
    public function scopeInternal($query)
    {
        return $query->where('visibility', 'internal');
    }

    public function scopeClientVisible($query)
    {
        return $query->where('visibility', 'client_visible');
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeForOrder($query, $orderId)
    {
        return $query->where('order_id', $orderId);
    }

    /**
     * الحصول على أنواع الملاحظات المتاحة
     */
    public static function getTypes(): array
    {
        return [
            'general' => 'ملاحظة عامة',
            'important' => 'ملاحظة مهمة',
            'warning' => 'تحذير',
            'status_change' => 'تغيير حالة'
        ];
    }

    /**
     * الحصول على أنواع الرؤية المتاحة
     */
    public static function getVisibilityTypes(): array
    {
        return [
            'internal' => 'داخلية (للإدمن فقط)',
            'client_visible' => 'مرئية للعميل'
        ];
    }
} 