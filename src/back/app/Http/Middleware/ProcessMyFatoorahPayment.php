<?php

namespace App\Http\Middleware;

use Closure;
use App\Services\MyFatoorahService;

class ProcessMyFatoorahPayment
{
    private $myfatoorahService;

    public function __construct(MyFatoorahService $myfatoorahService)
    {
        $this->myfatoorahService = $myfatoorahService;
    }

    public function handle($request, Closure $next)
    {
        $response = $next($request);
        $content = $response->getContent();
        $data = json_decode($content, true);

        // التحقق من أن الاستجابة ناجحة وتحتوي على طلب
        if (isset($data['status']) && $data['status'] === 'success' && 
            isset($data['data']['order']) && 
            isset($data['data']['order']['payment_method']) && 
            $data['data']['order']['payment_method'] === 'myfatoorah') {

            try {
                // إنشاء رابط الدفع
                $paymentResult = $this->myfatoorahService->createPaymentUrl(
                    $data['data']['order']['final_amount'],
                    $data['data']['order']['currency'],
                    $data['data']['client']['first_name'] . ' ' . $data['data']['client']['last_name'],
                    $data['data']['client']['email'],
                    str_replace('966', '', $data['data']['client']['phone']),
                    url('/api/payments/callback'),
                    url('/api/payments/error')
                );

                if ($paymentResult['success']) {
                    // إضافة بيانات الدفع للطلب
                    $data['data']['order']['myfatoorah_payment_url'] = $paymentResult['data']['InvoiceURL'];
                    $data['data']['order']['myfatoorah_invoice_id'] = $paymentResult['data']['InvoiceId'];
                    $data['data']['order']['payment_details'] = [
                        'payment_url' => $paymentResult['data']['InvoiceURL'],
                        'invoice_id' => $paymentResult['data']['InvoiceId']
                    ];

                    // تحديث الاستجابة
                    return response()->json($data);
                }
            } catch (\Exception $e) {
                // تسجيل الخطأ ولكن السماح للاستجابة الأصلية بالمرور
                \Log::error('MyFatoorah Payment Error: ' . $e->getMessage());
            }
        }

        return $response;
    }
}
