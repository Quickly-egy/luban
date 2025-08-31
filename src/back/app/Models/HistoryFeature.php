<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistoryFeature extends Model
{
    protected $fillable = [
        'title',
        'description',
        'icon',
        'has_checkmark',
        'order',
        'active'
    ];

    protected $casts = [
        'has_checkmark' => 'boolean',
        'active' => 'boolean',
        'order' => 'integer'
    ];
} 