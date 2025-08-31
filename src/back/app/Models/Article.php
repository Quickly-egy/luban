<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    use HasFactory;

    protected $fillable = [
        'news_category_id',
        'title',
        'short_description',
        'image',
        'publish_date',
        'tags',
        'publisher_name',
        'publisher_image',
        'publisher_description',
        'content',
    ];

    protected $hidden = [
        'image',
        'publisher_image',
    ];

    protected $appends = [
        'image_url',
        'publisher_image_url',
    ];

    protected $casts = [
        'tags' => 'array',
        'publish_date' => 'date',
    ];

    // العلاقة مع فئة الأخبار
    public function newsCategory()
    {
        return $this->belongsTo(NewsCategory::class);
    }

    // Accessor لرابط صورة المقال
    public function getImageUrlAttribute()
    {
        if ($this->image) {
            return url('storage/' . $this->image);
        }
        return null;
    }

    // Accessor لرابط صورة الناشر
    public function getPublisherImageUrlAttribute()
    {
        if ($this->publisher_image) {
            return url('storage/' . $this->publisher_image);
        }
        return null;
    }
}
