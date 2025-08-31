<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Wishlist extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'product_id'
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
    public static function addToWishlist($clientId, $productId): bool
    {
        return static::firstOrCreate([
            'client_id' => $clientId,
            'product_id' => $productId
        ]) ? true : false;
    }

    public static function removeFromWishlist($clientId, $productId): bool
    {
        return static::where('client_id', $clientId)
                     ->where('product_id', $productId)
                     ->delete() > 0;
    }

    public static function isInWishlist($clientId, $productId): bool
    {
        return static::where('client_id', $clientId)
                     ->where('product_id', $productId)
                     ->exists();
    }

    public static function getClientWishlist($clientId)
    {
        return static::with(['product.category', 'product.label'])
                     ->forClient($clientId)
                     ->orderBy('created_at', 'desc')
                     ->get();
    }

    public static function getWishlistCount($clientId): int
    {
        return static::forClient($clientId)->count();
    }
}
