<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'customer_id',
        'comment',
        'rating',
        'is_active',
        'is_admin_review'
    ];

    protected $casts = [
        'rating' => 'integer',
        'is_active' => 'boolean',
        'is_admin_review' => 'boolean',
    ];

    // Relationships
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Client::class, 'customer_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }

    public function scopeByCustomer($query, $customerId)
    {
        return $query->where('customer_id', $customerId);
    }

    public function scopeAdminReviews($query)
    {
        return $query->where('is_admin_review', true);
    }

    public function scopeCustomerReviews($query)
    {
        return $query->where('is_admin_review', false);
    }

    // Accessors
    public function getStarsAttribute(): string
    {
        return str_repeat('⭐', $this->rating);
    }

    public function getReviewerNameAttribute(): string
    {
        if ($this->is_admin_review) {
            return 'إدارة المتجر';
        }
        
        if ($this->customer) {
            return $this->customer->first_name . ' ' . $this->customer->last_name;
        }
        
        return 'زائر';
    }
}
