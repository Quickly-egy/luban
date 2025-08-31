<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cart extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'product_id',
        'quantity',
        'unit_price',
        'total_price'
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'total_price' => 'decimal:2'
    ];

    protected $appends = [
        'calculated_total'
    ];

    // العلاقات
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    // Accessors
    public function getCalculatedTotalAttribute(): float
    {
        return $this->unit_price * $this->quantity;
    }

    // Scopes للاستعلامات
    public function scopeForClient($query, $clientId)
    {
        return $query->where('client_id', $clientId);
    }

    public function scopeForProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }

    // وظائف مساعدة
    public static function addToCart($clientId, $productId, $quantity = 1): self
    {
        // جلب سعر المنتج الحالي
        $product = Product::findOrFail($productId);
        $unitPrice = $product->selling_price;
        $totalPrice = $unitPrice * $quantity;

        return static::updateOrCreate(
            [
                'client_id' => $clientId,
                'product_id' => $productId
            ],
            [
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total_price' => $totalPrice
            ]
        );
    }

    public static function updateQuantity($clientId, $productId, $quantity): ?self
    {
        $cartItem = static::where('client_id', $clientId)
                           ->where('product_id', $productId)
                           ->first();

        if ($cartItem) {
            $cartItem->quantity = $quantity;
            $cartItem->total_price = $cartItem->unit_price * $quantity;
            $cartItem->save();
            return $cartItem;
        }

        return null;
    }

    public static function removeFromCart($clientId, $productId): bool
    {
        return static::where('client_id', $clientId)
                     ->where('product_id', $productId)
                     ->delete() > 0;
    }

    public static function clearCart($clientId): bool
    {
        return static::forClient($clientId)->delete() > 0;
    }

    public static function getClientCart($clientId)
    {
        return static::with(['product.category', 'product.label'])
                     ->forClient($clientId)
                     ->orderBy('created_at', 'desc')
                     ->get();
    }

    public static function getCartSummary($clientId): array
    {
        $cartItems = static::forClient($clientId)->get();
        
        $totalItems = $cartItems->count();
        $totalQuantity = $cartItems->sum('quantity');
        $totalAmount = $cartItems->sum('total_price');

        return [
            'total_items' => $totalItems,
            'total_quantity' => $totalQuantity,
            'total_amount' => $totalAmount,
            'items' => $cartItems
        ];
    }

    public static function isInCart($clientId, $productId): bool
    {
        return static::where('client_id', $clientId)
                     ->where('product_id', $productId)
                     ->exists();
    }

    // تحديث السعر عند حفظ المنتج
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($cartItem) {
            $cartItem->total_price = $cartItem->unit_price * $cartItem->quantity;
        });
    }
}
