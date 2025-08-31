<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class HomeSlider extends Model
{
    use HasFactory;

    protected $fillable = [
        'desktop_image',
        'mobile_image',
        'order',
        'status'
    ];

    protected $hidden = [
        'desktop_image',
        'mobile_image'
    ];

    protected $appends = [
        'desktop_image_url',
        'mobile_image_url'
    ];

    public function getDesktopImageUrlAttribute()
    {
        return $this->desktop_image ? url('storage/' . $this->desktop_image) : null;
    }

    public function getMobileImageUrlAttribute()
    {
        return $this->mobile_image ? url('storage/' . $this->mobile_image) : null;
    }

    protected static function boot()
    {
        parent::boot();

        // عند إنشاء سلايدر جديد، إذا لم يتم تحديد الترتيب، اجعله آخر عنصر
        static::creating(function ($slider) {
            if (!$slider->order) {
                $slider->order = static::max('order') + 1;
            }
        });
    }
}
