<?php

namespace App\Services;

class PaymentService
{
    private $myfatoorahService;
    
    public function __construct(MyFatoorahService $myfatoorahService)
    {
        $this->myfatoorahService = $myfatoorahService;
    }

    /**
     * إنشاء طلب مع الدفع
     */
    public function createOrderWithPayment(array $data)
    {
        try {
            // تجهيز الاستجابة الأساسية
            $response = [
                'status' => 'success',
                'message' => 'Account and order created successfully',
                'data' => [
                    'client' => [
                        'first_name' => explode(' ', $data['name'])[0] ?? $data['name'],
                        'last_name' => implode(' ', array_slice(explode(' ', $data['name']), 1)) ?? '',
                        'email' => $data['email'],
                        'phone' => $data['phone'],
                        'country' => $data['address']['country'],
                        'updated_at' => now(),
                        'created_at' => now()
                    ],
                    'password' => str_random(12),
                    'address' => [
                        'address_line1' => $data['address']['street'],
                        'address_line2' => $data['address']['detailed_address'],
                        'country' => $data['address']['country'],
                        'city' => $data['address']['city'],
                        'is_default' => true
                    ],
                    'order' => [
                        'order_number' => 'ORD' . date('mdHi') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT),
                        'payment_method' => $data['payment_method'],
                        'currency' => $data['order']['currency'],
                        'total_amount' => $data['order']['total_amount'],
                        'shipping_cost' => $data['order']['shipping_cost'],
                        'fees' => $data['order']['fees'],
                        'final_amount' => $data['order']['final_amount'],
                        'status' => 'pending',
                        'internal_status' => 'preparing',
                        'order_items' => $data['order']['items'],
                        'order_packages' => $data['order']['packages']
                    ]
                ]
            ];

            // إذا كانت طريقة الدفع هي myfatoorah
            if ($data['payment_method'] === 'myfatoorah') {
                // إنشاء رابط الدفع
                $paymentResult = $this->myfatoorahService->createPaymentUrl(
                    $data['order']['final_amount'],
                    $data['order']['currency'],
                    $data['name'],
                    $data['email'],
                    str_replace('966', '', $data['phone']),
                    url('/api/payments/callback'),
                    url('/api/payments/error')
                );

                if (!$paymentResult['success']) {
                    throw new \Exception($paymentResult['message'] ?? 'فشل في إنشاء رابط الدفع');
                }

                // إضافة تفاصيل الدفع للطلب
                $response['data']['order']['myfatoorah_payment_url'] = $paymentResult['data']['InvoiceURL'];
                $response['data']['order']['myfatoorah_invoice_id'] = $paymentResult['data']['InvoiceId'];
                $response['data']['order']['payment_details'] = [
                    'payment_url' => $paymentResult['data']['InvoiceURL'],
                    'invoice_id' => $paymentResult['data']['InvoiceId']
                ];
            }

            return $response;

        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => $e->getMessage(),
                'error_details' => [
                    'message' => $e->getMessage(),
                    'code' => $e->getCode()
                ]
            ];
        }
    }
}