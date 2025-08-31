<?php

use Illuminate\Support\Facades\Route;
use App\Services\MyFatoorahService;

Route::get('/test-payment', function () {
    try {
        $myfatoorah = new MyFatoorahService();
        
        $result = $myfatoorah->createPaymentUrl(
            1.00, // المبلغ - ريال واحد فقط
            'SAR',   // العملة - ريال سعودي
            'عميل تجريبي', // اسم العميل
            'test@example.com', // البريد الإلكتروني
            '50000000', // رقم الهاتف
            url('/api/payments/callback'), // رابط النجاح
            url('/api/payments/error') // رابط الفشل
        );

        if ($result['success']) {
            return [
                'success' => true,
                'message' => 'تم إنشاء رابط الدفع بنجاح',
                'payment_url' => $result['data']['InvoiceURL'],
                'invoice_id' => $result['data']['InvoiceId'],
                'amount' => '1.00 SAR', // إضافة معلومات المبلغ للتوضيح
                'debug_info' => [
                    'callback_url' => url('/api/payments/callback'),
                    'error_url' => url('/api/payments/error')
                ]
            ];
        } else {
            return [
                'success' => false,
                'message' => $result['message'],
                'debug_info' => [
                    'full_response' => $result,
                    'callback_url' => url('/api/payments/callback'),
                    'error_url' => url('/api/payments/error')
                ]
            ];
        }
    } catch (\Exception $e) {
        return [
            'success' => false,
            'message' => 'حدث خطأ أثناء إنشاء رابط الدفع',
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ];
    }
});