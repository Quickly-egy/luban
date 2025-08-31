<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class AbandonedCart extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'cart_data',
        'total_amount',
        'items_count',
        'session_id',
        'abandoned_at'
    ];

    protected $casts = [
        'cart_data' => 'array',
        'total_amount' => 'decimal:2',
        'items_count' => 'integer',
        'abandoned_at' => 'datetime'
    ];

    // العلاقات
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    // دوال مساعدة
    public static function saveAbandonedCart($clientId, $cartData, $sessionId = null)
    {
        // حساب المجموع وعدد العناصر
        $totalAmount = 0;
        $itemsCount = 0;
        
        // التعامل مع السلة الفارغة
        if (!empty($cartData)) {
            foreach ($cartData as $item) {
                $totalAmount += ($item['unit_price'] ?? 0) * ($item['quantity'] ?? 0);
                $itemsCount += $item['quantity'] ?? 0;
            }
        }

        // البحث عن سلة متروكة موجودة لنفس العميل
        $existingCart = self::where('client_id', $clientId)->first();
        
        if ($existingCart) {
            // تحديث البيانات الموجودة
            $existingCart->update([
                'cart_data' => $cartData,
                'total_amount' => $totalAmount,
                'items_count' => $itemsCount,
                'session_id' => $sessionId,
                'abandoned_at' => now()
            ]);
            
            return $existingCart;
        } else {
            // إنشاء سلة متروكة جديدة
            return self::create([
                'client_id' => $clientId,
                'cart_data' => $cartData,
                'total_amount' => $totalAmount,
                'items_count' => $itemsCount,
                'session_id' => $sessionId,
                'abandoned_at' => now()
            ]);
        }
    }

    // الحصول على إحصائيات المنتجات الأكثر تركاً
    public static function getMostAbandonedProducts($limit = 10)
    {
        $abandonedCarts = self::all();
        $productStats = [];

        foreach ($abandonedCarts as $cart) {
            foreach ($cart->cart_data as $item) {
                $productId = $item['product_id'] ?? null;
                if ($productId) {
                    if (!isset($productStats[$productId])) {
                        $productStats[$productId] = [
                            'product_id' => $productId,
                            'product_name' => $item['product_name'] ?? 'غير محدد',
                            'abandoned_count' => 0,
                            'total_quantity' => 0,
                            'total_value' => 0
                        ];
                    }
                    
                    $productStats[$productId]['abandoned_count']++;
                    $productStats[$productId]['total_quantity'] += $item['quantity'] ?? 0;
                    $productStats[$productId]['total_value'] += ($item['unit_price'] ?? 0) * ($item['quantity'] ?? 0);
                }
            }
        }

        // ترتيب حسب عدد مرات الترك
        usort($productStats, function($a, $b) {
            return $b['abandoned_count'] <=> $a['abandoned_count'];
        });

        return array_slice($productStats, 0, $limit);
    }

    // الحصول على إحصائيات عامة
    public static function getStatistics()
    {
        $totalCarts = self::count();
        $totalValue = self::sum('total_amount');
        $avgValue = $totalCarts > 0 ? $totalValue / $totalCarts : 0;
        $totalItems = self::sum('items_count');

        return [
            'total_abandoned_carts' => $totalCarts,
            'total_abandoned_value' => $totalValue,
            'average_cart_value' => round($avgValue, 2),
            'total_abandoned_items' => $totalItems,
            'most_abandoned_products' => self::getMostAbandonedProducts(5)
        ];
    }

    // فلترة حسب التاريخ
    public function scopeInDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('abandoned_at', [$startDate, $endDate]);
    }

    // فلترة السلات الحديثة (آخر 30 يوم)
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('abandoned_at', '>=', Carbon::now()->subDays($days));
    }
}
