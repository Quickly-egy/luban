<?php

namespace App\Http\Controllers;

use App\Services\MyFatoorahService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    private $myFatoorahService;

    public function __construct(MyFatoorahService $myFatoorahService)
    {
        $this->myFatoorahService = $myFatoorahService;
    }

    /**
     * إنشاء طلب دفع جديد
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function initiatePayment(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'currency' => 'required|string|size:3',
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email',
            'customer_phone' => 'required|string',
        ]);

        $callbackUrl = route('payment.callback');
        $errorUrl = route('payment.error');

        $result = $this->myFatoorahService->createPaymentUrl(
            $request->amount,
            $request->currency,
            $request->customer_name,
            $request->customer_email,
            $request->customer_phone,
            $callbackUrl,
            $errorUrl
        );

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message']
            ], 400);
        }

        return response()->json([
            'success' => true,
            'data' => $result['data']
        ]);
    }

    /**
     * معالجة استجابة الدفع
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function callback(Request $request)
    {
        $paymentId = $request->input('paymentId');
        if (!$paymentId) {
            return response()->json([
                'success' => false,
                'message' => 'Payment ID is required'
            ], 400);
        }

        $result = $this->myFatoorahService->getPaymentStatus($paymentId);

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message']
            ], 400);
        }

        // هنا يمكنك معالجة نتيجة الدفع حسب احتياجات تطبيقك
        // مثل تحديث حالة الطلب في قاعدة البيانات

        return response()->json([
            'success' => true,
            'data' => $result['data']
        ]);
    }

    /**
     * معالجة أخطاء الدفع
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function error(Request $request)
    {
        return response()->json([
            'success' => false,
            'message' => 'Payment failed',
            'data' => $request->all()
        ], 400);
    }
}

