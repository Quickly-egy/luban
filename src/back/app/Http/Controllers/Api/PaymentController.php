<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MyFatoorahService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    private $myfatoorahService;

    public function __construct(MyFatoorahService $myfatoorahService)
    {
        $this->myfatoorahService = $myfatoorahService;
    }

    /**
     * إنشاء رابط دفع MyFatoorah
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function createMyFatoorahPayment(Request $request)
    {
        try {
            // التحقق من صحة البيانات
            $validator = Validator::make($request->all(), [
                'amount' => 'required|numeric|min:1',
                'currency' => 'required|string|in:SAR,KWD,BHD,AED,QAR,OMR,JOD,EGP',
                'customer_name' => 'required|string|max:255',
                'customer_email' => 'required|email|max:255',
                'customer_phone' => 'required|string|max:20',
                'language' => 'nullable|string|in:ar,en',
                'success_url' => 'nullable|url',
                'error_url' => 'nullable|url',
                'order_id' => 'nullable|string|max:50',
                'order_reference' => 'nullable|string|max:50'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            // تجهيز رقم الهاتف (إزالة كود الدولة إذا كان موجوداً)
            $phone = $request->customer_phone;
            if (str_starts_with($phone, '+')) {
                $phone = substr($phone, 1);
            }
            if (str_starts_with($phone, '00')) {
                $phone = substr($phone, 2);
            }
            if (str_starts_with($phone, '966')) {
                $phone = substr($phone, 3);
            }

            // إنشاء رابط الدفع
            $response = $this->myfatoorahService->createPaymentUrl(
                (float) $request->amount,
                $request->currency,
                $request->customer_name,
                $request->customer_email,
                $phone,
                $request->success_url ?? url('/api/myfatoorah/callback'),
                $request->error_url ?? url('/api/myfatoorah/error')
            );

            if (!$response['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'فشل في إنشاء رابط الدفع',
                    'error' => $response['message'] ?? 'خطأ غير معروف'
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء رابط الدفع بنجاح',
                'data' => [
                    'payment_url' => $response['data']['InvoiceURL'],
                    'invoice_id' => $response['data']['InvoiceId'],
                    'amount' => $request->amount,
                    'currency' => $request->currency,
                    'customer_name' => $request->customer_name,
                    'customer_email' => $request->customer_email,
                    'customer_phone' => $phone,
                    'order_id' => $request->order_id,
                    'order_reference' => $request->order_reference
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('MyFatoorah payment creation failed:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إنشاء رابط الدفع',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * معالجة الاستجابة الناجحة من MyFatoorah
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function myFatoorahCallback(Request $request)
    {
        try {
            \Log::info('MyFatoorah callback received:', $request->all());

            $paymentId = $request->input('paymentId');
            if (!$paymentId) {
                throw new \Exception('Payment ID not found in callback');
            }

            $paymentStatus = $this->myfatoorahService->getPaymentStatus($paymentId);
            
            if (!$paymentStatus['success']) {
                throw new \Exception('Failed to get payment status: ' . ($paymentStatus['message'] ?? 'Unknown error'));
            }

            return response()->json([
                'success' => true,
                'message' => 'تم استلام تأكيد الدفع',
                'data' => $paymentStatus['data']
            ]);

        } catch (\Exception $e) {
            \Log::error('MyFatoorah callback processing failed:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء معالجة تأكيد الدفع',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * معالجة الخطأ من MyFatoorah
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function myFatoorahError(Request $request)
    {
        \Log::error('MyFatoorah payment error:', $request->all());

        return response()->json([
            'success' => false,
            'message' => 'فشلت عملية الدفع',
            'data' => $request->all()
        ], 400);
    }
}
