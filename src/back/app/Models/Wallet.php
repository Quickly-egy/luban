<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'type',
        'balance',
        'currency',
        'payment_method',
        'settings',
        'is_active',
        'description'
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'settings' => 'array',
        'is_active' => 'boolean'
    ];

    // العلاقات
    public function externalBills(): HasMany
    {
        return $this->hasMany(ExternalBill::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    // إنشاء المحافظ الافتراضية
    public static function createDefaultWallets()
    {
        $defaultWallets = [
            [
                'name' => 'الكاش',
                'slug' => 'cash',
                'type' => 'default',
                'payment_method' => 'cash',
                'description' => 'محفظة الدفع النقدي'
            ],
            [
                'name' => 'نتابي بايمنت',
                'slug' => 'netapay',
                'type' => 'default',
                'payment_method' => 'netapay',
                'description' => 'محفظة نتابي بايمنت'
            ],
            [
                'name' => 'ماي فاتورة',
                'slug' => 'myfatoorah',
                'type' => 'default',
                'payment_method' => 'myfatoorah',
                'description' => 'محفظة ماي فاتورة'
            ]
        ];

        foreach ($defaultWallets as $walletData) {
            self::firstOrCreate(
                ['slug' => $walletData['slug']],
                $walletData
            );
        }
    }

    // إضافة مبلغ للمحفظة
    public function addBalance($amount, $description = null, $orderId = null, $externalBillId = null)
    {
        $balanceBefore = $this->balance;
        $this->balance += $amount;
        $this->save();

        // تسجيل المعاملة
        $this->transactions()->create([
            'type' => 'credit',
            'amount' => $amount,
            'balance_before' => $balanceBefore,
            'balance_after' => $this->balance,
            'description' => $description ?? "إضافة مبلغ {$amount} للمحفظة",
            'order_id' => $orderId,
            'external_bill_id' => $externalBillId
        ]);

        return $this;
    }

    // خصم مبلغ من المحفظة
    public function deductBalance($amount, $description = null, $orderId = null, $externalBillId = null)
    {
        if ($this->balance < $amount) {
            throw new \Exception('الرصيد غير كافي في المحفظة');
        }

        $balanceBefore = $this->balance;
        $this->balance -= $amount;
        $this->save();

        // تسجيل المعاملة
        $this->transactions()->create([
            'type' => 'debit',
            'amount' => $amount,
            'balance_before' => $balanceBefore,
            'balance_after' => $this->balance,
            'description' => $description ?? "خصم مبلغ {$amount} من المحفظة",
            'order_id' => $orderId,
            'external_bill_id' => $externalBillId
        ]);

        return $this;
    }

    // الحصول على المحفظة حسب طريقة الدفع
    public static function getByPaymentMethod($paymentMethod)
    {
        return self::where('payment_method', $paymentMethod)
                   ->where('is_active', true)
                   ->first();
    }

    // إحصائيات المحفظة
    public function getStatistics($startDate = null, $endDate = null)
    {
        $query = $this->transactions();
        
        if ($startDate && $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        }

        $transactions = $query->get();
        
        return [
            'total_credits' => $transactions->where('type', 'credit')->sum('amount'),
            'total_debits' => $transactions->where('type', 'debit')->sum('amount'),
            'transaction_count' => $transactions->count(),
            'current_balance' => $this->balance
        ];
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDefault($query)
    {
        return $query->where('type', 'default');
    }

    public function scopeCustom($query)
    {
        return $query->where('type', 'custom');
    }
}
