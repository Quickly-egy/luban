<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;

class Admin extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'country',
        'status',
        'password',
        'two_factor_enabled',
        'two_factor_code',
        'two_factor_expires_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_code',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'two_factor_enabled' => 'boolean',
        'two_factor_expires_at' => 'datetime',
    ];

    public function roles()
    {
        return $this->belongsToMany(Role::class);
    }

    /**
     * العلاقة مع التذاكر المُخصصة
     */
    public function assignedTickets()
    {
        return $this->hasMany(Ticket::class, 'assigned_to');
    }

    /**
     * العلاقة مع رسائل التذاكر
     */
    public function ticketMessages()
    {
        return $this->hasMany(TicketMessage::class, 'sender_id')
                    ->where('sender_type', 'admin');
    }

    public function isActive()
    {
        return $this->status === 'active';
    }

    /**
     * Check if two factor authentication is enabled
     */
    public function hasTwoFactorEnabled()
    {
        return $this->two_factor_enabled;
    }

    /**
     * Generate two factor code
     */
    public function generateTwoFactorCode()
    {
        // توليد 6 أرقام عشوائية
        $this->two_factor_code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $this->two_factor_expires_at = now()->addMinutes(5);
        $this->save();
        
        return $this->two_factor_code;
    }

    /**
     * Verify two factor code
     */
    public function verifyTwoFactorCode($code)
    {
        if ($this->two_factor_code === $code && $this->two_factor_expires_at > now()) {
            $this->two_factor_code = null;
            $this->two_factor_expires_at = null;
            $this->save();
            return true;
        }
        return false;
    }
}
