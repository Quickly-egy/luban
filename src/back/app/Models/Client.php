<?php

namespace App\Models;

use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'country',
        'password',
        'gender',
        'is_active',
        'otp',
        'otp_expires_at',
        'two_factor_enabled',
        'two_factor_code',
        'two_factor_expires_at',
        'email_verified',
        'verification_code',
        'verification_code_expires_at',
        'password_reset_code',
        'password_reset_expires_at'
    ];

    protected $hidden = [
        'password',
        'otp',
        'otp_expires_at',
        'two_factor_code',
        'two_factor_expires_at',
        'verification_code',
        'verification_code_expires_at',
        'password_reset_code',
        'password_reset_expires_at'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'otp_expires_at' => 'datetime',
        'two_factor_enabled' => 'boolean',
        'two_factor_expires_at' => 'datetime',
        'email_verified' => 'boolean',
        'verification_code_expires_at' => 'datetime',
        'password_reset_expires_at' => 'datetime'
    ];

    /**
     * Generate random 6-digit two factor code
     */
    public function generateTwoFactorCode()
    {
        $this->two_factor_code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $this->two_factor_expires_at = Carbon::now()->addMinutes(10);
        $this->save();
        
        return $this->two_factor_code;
    }

    /**
     * Verify two factor code
     */
    public function verifyTwoFactorCode($code)
    {
        return $this->two_factor_code === $code && 
               $this->two_factor_expires_at && 
               $this->two_factor_expires_at->isFuture();
    }

    /**
     * Clear two factor code
     */
    public function clearTwoFactorCode()
    {
        $this->two_factor_code = null;
        $this->two_factor_expires_at = null;
        $this->save();
    }

    /**
     * Send two factor code via WhatsApp
     */
    public function sendTwoFactorCode()
    {
        if (!$this->phone) {
            return false;
        }

        $code = $this->generateTwoFactorCode();
        $message = "رمز التحقق من الهوية لـ Luban Elgazal: {$code}. صالح لمدة 10 دقائق.";

        try {
            $whatsapp = new WhatsAppService();
            return $whatsapp->sendMessage($this->phone, $message);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Enable two factor authentication
     */
    public function enableTwoFactor()
    {
        $this->two_factor_enabled = true;
        $this->save();
    }

    /**
     * Disable two factor authentication
     */
    public function disableTwoFactor()
    {
        $this->two_factor_enabled = false;
        $this->clearTwoFactorCode();
    }

    /**
     * Check if two factor code is valid and not expired
     */
    public function isValidTwoFactorCode($code)
    {
        return $this->two_factor_code === $code 
            && $this->two_factor_expires_at 
            && $this->two_factor_expires_at->isFuture();
    }

    // ==================== Email Verification Methods ====================

    /**
     * Generate email verification code
     */
    public function generateVerificationCode()
    {
        $this->verification_code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $this->verification_code_expires_at = Carbon::now()->addMinutes(10);
        $this->save();

        return $this->verification_code;
    }

    /**
     * Send verification code via WhatsApp
     */
    public function sendVerificationCode()
    {
        $code = $this->generateVerificationCode();
        
        $whatsappService = new WhatsAppService();
        $message = "أهلاً بك في منصة لبان الغزال!\n\nكود التحقق من تسجيل الحساب: {$code}\n\nهذا الكود صالح لمدة 10 دقائق فقط.";
        
        return $whatsappService->sendMessage($this->phone, $message);
    }

    /**
     * Verify email verification code
     */
    public function verifyEmailCode($code)
    {
        if ($this->verification_code === $code 
            && $this->verification_code_expires_at 
            && $this->verification_code_expires_at->isFuture()) {
            
            $this->email_verified = true;
            $this->verification_code = null;
            $this->verification_code_expires_at = null;
            $this->save();
            
            return true;
        }
        
        return false;
    }

    // ==================== Password Reset Methods ====================

    /**
     * Generate password reset code
     */
    public function generatePasswordResetCode()
    {
        $this->password_reset_code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $this->password_reset_expires_at = Carbon::now()->addMinutes(10);
        $this->save();

        return $this->password_reset_code;
    }

    /**
     * Send password reset code via WhatsApp
     */
    public function sendPasswordResetCode()
    {
        $code = $this->generatePasswordResetCode();
        
        $whatsappService = new WhatsAppService();
        $message = "طلب إعادة تعيين كلمة المرور\n\nكود إعادة التعيين: {$code}\n\nهذا الكود صالح لمدة 10 دقائق فقط.\n\nإذا لم تطلب هذا، تجاهل هذه الرسالة.";
        
        return $whatsappService->sendMessage($this->phone, $message);
    }

    /**
     * Verify password reset code
     */
    public function verifyPasswordResetCode($code)
    {
        return $this->password_reset_code === $code 
            && $this->password_reset_expires_at 
            && $this->password_reset_expires_at->isFuture();
    }

    /**
     * Reset password using code
     */
    public function resetPasswordWithCode($code, $newPassword)
    {
        if ($this->verifyPasswordResetCode($code)) {
            $this->password = Hash::make($newPassword);
            $this->password_reset_code = null;
            $this->password_reset_expires_at = null;
            $this->save();
            
            return true;
        }
        
        return false;
    }

    // ==================== Relationships ====================

    /**
     * العلاقة مع التذاكر
     */
    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * العلاقة مع رسائل التذاكر
     */
    public function ticketMessages()
    {
        return $this->hasMany(TicketMessage::class, 'sender_id')
                    ->where('sender_type', 'client');
    }

    /**
     * العلاقة مع عربة التسوق
     */
    public function cart()
    {
        return $this->hasMany(Cart::class);
    }

    /**
     * العلاقة مع قائمة المفضلة
     */
    public function wishlist()
    {
        return $this->hasMany(Wishlist::class);
    }

    /**
     * العلاقة مع الطلبات
     */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get the addresses for the client.
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(ClientAddress::class);
    }
}
