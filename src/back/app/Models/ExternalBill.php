<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExternalBill extends Model
{
    use HasFactory;

    protected $fillable = [
        'bill_number',
        'wallet_id',
        'order_id',
        'amount',
        'currency',
        'payment_method',
        'status',
        'external_reference',
        'payment_details',
        'description',
        'paid_at',
        'due_date'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_details' => 'array',
        'paid_at' => 'datetime',
        'due_date' => 'datetime'
    ];

    // العلاقات
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    // إنشاء فاتورة خارجية جديدة
    public static function createFromOrder($orderId, $amount, $paymentMethod, $description = null)
    {
        // البحث عن المحفظة المناسبة حسب طريقة الدفع
        $wallet = Wallet::getByPaymentMethod($paymentMethod);
        
        if (!$wallet) {
            throw new \Exception("لا توجد محفظة مرتبطة بطريقة الدفع: {$paymentMethod}");
        }

        // إنشاء رقم فاتورة فريد
        $billNumber = self::generateBillNumber();

        // إنشاء الفاتورة
        $bill = self::create([
            'bill_number' => $billNumber,
            'wallet_id' => $wallet->id,
            'order_id' => $orderId,
            'amount' => $amount,
            'payment_method' => $paymentMethod,
            'status' => 'pending',
            'description' => $description ?? "فاتورة للطلب رقم {$orderId}"
        ]);

        return $bill;
    }

    // تأكيد دفع الفاتورة
    public function markAsPaid($externalReference = null, $paymentDetails = null)
    {
        $this->status = 'paid';
        $this->paid_at = now();
        $this->external_reference = $externalReference;
        
        if ($paymentDetails) {
            $this->payment_details = $paymentDetails;
        }
        
        $this->save();

        // إضافة المبلغ للمحفظة
        $this->wallet->addBalance(
            $this->amount,
            "دفع فاتورة رقم {$this->bill_number}",
            $this->order_id,
            $this->id
        );

        return $this;
    }

    // إلغاء الفاتورة
    public function cancel($reason = null)
    {
        $this->status = 'cancelled';
        $this->description = $this->description . ($reason ? " - سبب الإلغاء: {$reason}" : '');
        $this->save();

        return $this;
    }

    // استرداد الفاتورة
    public function refund($reason = null)
    {
        if ($this->status !== 'paid') {
            throw new \Exception('لا يمكن استرداد فاتورة غير مدفوعة');
        }

        $this->status = 'refunded';
        $this->description = $this->description . ($reason ? " - سبب الاسترداد: {$reason}" : '');
        $this->save();

        // خصم المبلغ من المحفظة
        $this->wallet->deductBalance(
            $this->amount,
            "استرداد فاتورة رقم {$this->bill_number}",
            $this->order_id,
            $this->id
        );

        return $this;
    }

    // توليد رقم فاتورة فريد
    public static function generateBillNumber()
    {
        $prefix = 'EXT';
        $date = now()->format('Ymd');
        $sequence = str_pad(self::whereDate('created_at', today())->count() + 1, 4, '0', STR_PAD_LEFT);
        
        return "{$prefix}-{$date}-{$sequence}";
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    public function scopeRefunded($query)
    {
        return $query->where('status', 'refunded');
    }

    public function scopeByPaymentMethod($query, $paymentMethod)
    {
        return $query->where('payment_method', $paymentMethod);
    }

    public function scopeByWallet($query, $walletId)
    {
        return $query->where('wallet_id', $walletId);
    }
}
