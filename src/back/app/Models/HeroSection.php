<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HeroSection extends Model
{
    protected $table = 'hero_section';

    protected $fillable = [
        'title',
        'subtitle',
        'shop_button_text',
        'shop_button_link',
        'contact_button_text',
        'contact_button_link',
        'active'
    ];

    protected $casts = [
        'active' => 'boolean'
    ];
} 