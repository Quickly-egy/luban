<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PackageReview extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'package_id',
        'customer_id',
        'reviewer_name',
        'rating',
        'comment',
        'is_admin_review',
        'is_active'
    ];

    protected $casts = [
        'rating' => 'integer',
        'is_admin_review' => 'boolean',
        'is_active' => 'boolean'
    ];

    protected $appends = ['stars'];

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function getStarsAttribute()
    {
        return str_repeat('⭐', $this->rating);
    }
} 