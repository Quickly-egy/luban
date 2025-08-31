<?php

namespace App\Services;

use MyFatoorah\Library\API\Payment\MyFatoorahPaymentEmbedded;

class MyFatoorahService
{
    private $mfPayment;

    public function __construct()
    {
        $apiKey = config('myfatoorah.api_key');
        $countryIso = config('myfatoorah.country_iso');
        $testMode = config('myfatoorah.test_mode');
        $apiUrl = config('myfatoorah.api_url');

        \Log::channel('daily')->info('=== MyFatoorah Service Constructor ===');
        \Log::channel('daily')->info('Config values:', [
            'apiKey' => substr($apiKey, 0, 10) . '...',
            'countryIso' => $countryIso,
            'testMode' => $testMode,
            'apiUrl' => $apiUrl
        ]);

        $config = [
            'apiKey' => $apiKey,
            'countryCode' => $countryIso,
            'isTest' => $testMode,
            'apiUrl' => $apiUrl
        ];
        
        \Log::info('MyFatoorah Service - Initializing with config:', [
            'apiKey' => substr(config('myfatoorah.api_key'), 0, 10) . '...',
            'countryCode' => config('myfatoorah.country_iso'),
            'isTest' => config('myfatoorah.test_mode'),
            'apiUrl' => config('myfatoorah.api_url')
        ]);

        try {
            $this->mfPayment = new MyFatoorahPaymentEmbedded($config);
            \Log::info('MyFatoorah Service - Initialized successfully');
        } catch (\Exception $e) {
            \Log::error('MyFatoorah Service - Failed to initialize:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * إنشاء رابط الدفع
     *
     * @param float $amount
     * @param string $currency
     * @param string $customerName
     * @param string $customerEmail
     * @param string $customerPhone
     * @param string $callbackUrl
     * @param string $errorUrl
     * @return array
     */
    public function createPaymentUrl(
        float $amount,
        string $currency,
        string $customerName,
        string $customerEmail,
        string $customerPhone,
        string $callbackUrl = null,
        string $errorUrl = null
    ) {
        // استخدام الروابط من ملف التكوين إذا لم يتم تمرير روابط مخصصة
        $callbackUrl = $callbackUrl ?? config('myfatoorah.success_url');
        $errorUrl = $errorUrl ?? config('myfatoorah.error_url');
        try {
            \Log::info('MyFatoorah Service - Creating payment URL with data:', [
                'amount' => $amount,
                'currency' => $currency,
                'customerName' => $customerName,
                'customerEmail' => $customerEmail,
                'customerPhone' => $customerPhone,
                'config' => [
                    'apiKey' => substr(config('myfatoorah.api_key'), 0, 10) . '...',
                    'countryCode' => config('myfatoorah.country_iso'),
                    'isTest' => config('myfatoorah.test_mode'),
                    'apiUrl' => config('myfatoorah.api_url')
                ]
            ]);

            $curlData = [
                'NotificationOption' => 'Lnk',
                'InvoiceValue' => $amount,
                'CustomerName' => $customerName,
                'CustomerEmail' => $customerEmail,
                'CustomerMobile' => $customerPhone,
                'CallBackUrl' => $callbackUrl,
                'ErrorUrl' => $errorUrl,
                'Language' => 'ar',
                'DisplayCurrencyIso' => $currency
            ];

            \Log::info('MyFatoorah Service - Sending request with data:', $curlData);
            
            \Log::channel('daily')->info('=== MyFatoorah Service - Creating Invoice ===');
            \Log::channel('daily')->info('Request data:', $curlData);
            
            try {
                \Log::channel('daily')->info('Calling getInvoiceURL...');
                $invoiceData = $this->mfPayment->getInvoiceURL($curlData);
                \Log::channel('daily')->info('Raw response:', ['response' => $invoiceData]);
            } catch (\Exception $e) {
                \Log::channel('daily')->error('API call failed:', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                throw $e;
            }
            
            \Log::info('MyFatoorah Service - Received response:', ['response' => $invoiceData]);

            // التحقق من الاستجابة المباشرة
            // تحويل المفاتيح إلى الحالة الصحيحة
            $invoiceUrl = $invoiceData['invoiceURL'] ?? $invoiceData['InvoiceURL'] ?? $invoiceData['Data']['InvoiceURL'] ?? null;
            $invoiceId = $invoiceData['invoiceId'] ?? $invoiceData['InvoiceId'] ?? $invoiceData['Data']['InvoiceId'] ?? null;

            if ($invoiceUrl) {
                $result = [
                    'success' => true,
                    'data' => [
                        'InvoiceURL' => $invoiceUrl,
                        'InvoiceId' => $invoiceId
                    ]
                ];
                \Log::info('MyFatoorah Service - Returning success response:', $result);
                return $result;
            }
            
            \Log::warning('MyFatoorah Service - Invoice URL not found in response');

            return [
                'success' => false,
                'message' => 'لم يتم العثور على رابط الدفع في الاستجابة',
                'raw_response' => $invoiceData
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ];
        }
    }

    /**
     * التحقق من حالة الدفع
     *
     * @param string $paymentId
     * @return array
     */
    public function getPaymentStatus($paymentId)
    {
        try {
            $paymentData = $this->mfPayment->getPaymentStatus($paymentId, 'PaymentId');
            return [
                'success' => true,
                'data' => $paymentData
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}