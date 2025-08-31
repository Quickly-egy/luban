<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoginLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'admin_id',
        'ip_address',
        'device_type',
        'device_name',
        'browser',
        'browser_version',
        'platform',
        'platform_version',
        'city',
        'region',
        'country',
        'login_at'
    ];

    protected $casts = [
        'login_at' => 'datetime'
    ];

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }
}
