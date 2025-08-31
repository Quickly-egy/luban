<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Models\Order;

class OrderExternalController extends Controller
{
    private string $baseUrl;
    private string $username;
    private string $password;

    public function __construct()
    {
        $this->baseUrl = env('ASYAD_API_BASE', 'https://apix.asyadexpress.com');
        $this->username = env('ASYAD_USERNAME', 'Luban_GH');
        $this->password = env('ASYAD_PASSWORD', 'Lu_gh456');
    }

    /**
     * إرسال طلب إلى API الخارجي
     * POST /api/external-order
     */
    public function submitOrder(Request $request)
    {
        try {
            Log::info('🚀 بدء إرسال طلب إلى API الخارجي', [
                'request_id' => uniqid('order_', true)
            ]);

            // الحصول على الـ token من الـ Cache أو تسجيل دخول جديد
            $token = $this->getValidToken();
            
            if (!$token) {
                return response()->json([
                    'success' => false,
                    'message' => 'فشل في تسجيل الدخول إلى API الخارجي',
                    'error' => 'Authentication failed'
                ], 401);
            }

            // إرسال البيانات إلى API الخارجي
            $orderData = $request->all();
            $result = $this->sendOrderToAPI($token, $orderData);

            if ($result['success']) {
                Log::info('✅ تم إرسال الطلب بنجاح', [
                    'order_ref' => $orderData['ClientOrderRef'] ?? 'N/A',
                    'external_response' => $result['data']
                ]);

                // حفظ بيانات الشحن في قاعدة البيانات
                $shippingDataSaved = $this->saveShippingDataToOrder($orderData, $result['data']);

                return response()->json([
                    'success' => true,
                    'message' => 'تم إرسال الطلب بنجاح',
                    'data' => $result['data'],
                    'external_api_status' => $result['status'],
                    'order_updated' => $shippingDataSaved
                ]);
            } else {
                Log::error('❌ فشل في إرسال الطلب', [
                    'error' => $result['error'],
                    'order_ref' => $orderData['ClientOrderRef'] ?? 'N/A',
                    'full_response' => $result['data'] ?? null,
                    'http_status' => $result['status'] ?? null
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'فشل في إرسال الطلب إلى API الخارجي',
                    'error' => $result['error'],
                    'external_api_status' => $result['status'] ?? null,
                    'external_api_response' => $result['data'] ?? null
                ], $result['http_status'] ?? 500);
            }

        } catch (\Exception $e) {
            Log::error('💥 خطأ عام في إرسال الطلب: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء معالجة الطلب',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * الحصول على token صالح (من Cache أو login جديد)
     */
    private function getValidToken(): ?string
    {
        $cacheKey = 'asyad_api_token';
        
        // التحقق من الـ Cache أولاً
        $cachedToken = Cache::get($cacheKey);
        if ($cachedToken) {
            Log::info('🗄️ استخدام token من الذاكرة المؤقتة');
            return $cachedToken;
        }

        // تسجيل دخول جديد
        Log::info('🔑 تسجيل دخول جديد للحصول على token');
        return $this->loginAndGetToken();
    }

    /**
     * تسجيل الدخول والحصول على token
     */
    private function loginAndGetToken(): ?string
    {
        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Cookie' => 'TS0112bcbc=012c413b7ecb382879b46b03ea750b589ce039412c35c909879d7313e99cf924ad2a1a01982f57bc66706cc2ea05303ca3189b1e03'
                ])
                ->post($this->baseUrl . '/login', [
                    'username' => $this->username,
                    'password' => $this->password
                ]);

            // status 302 يعني نجاح في هذا الـ API
            if (!$response->successful() && $response->status() !== 302) {
                Log::error('❌ فشل في تسجيل الدخول - HTTP Status: ' . $response->status());
                return null;
            }

            $data = $response->json();
            
            if (isset($data['status']) && $data['status'] == 302 && isset($data['data']['token'])) {
                $token = $data['data']['token'];
                
                // حفظ الـ token في الـ Cache لمدة 55 دقيقة (أقل من ساعة للأمان)
                Cache::put('asyad_api_token', $token, 55 * 60);
                
                Log::info('✅ تم تسجيل الدخول بنجاح', [
                    'merchant_code' => $data['data']['merchant_code'] ?? 'N/A',
                    'request_id' => $data['request_id'] ?? 'N/A'
                ]);

                return $token;
            } else {
                Log::error('❌ استجابة تسجيل دخول غير صالحة', ['response' => $data]);
                return null;
            }

        } catch (\Exception $e) {
            Log::error('💥 خطأ في تسجيل الدخول: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * إرسال بيانات الطلب إلى API الخارجي
     */
    private function sendOrderToAPI(string $token, array $orderData): array
    {
        try {
            $response = Http::timeout(60)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $token,
                    'Cookie' => 'TS0112bcbc=012c413b7ecb382879b46b03ea750b589ce039412c35c909879d7313e99cf924ad2a1a01982f57bc66706cc2ea05303ca3189b1e03'
                ])
                ->post($this->baseUrl . '/v2/orders', $orderData);

            $responseData = $response->json();
            $httpStatus = $response->status();

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $responseData,
                    'status' => $httpStatus
                ];
            } else {
                // إذا كان الخطأ 401، قد يكون الـ token منتهي الصلاحية
                if ($httpStatus === 401) {
                    Log::warning('🔑 Token منتهي الصلاحية، محاولة تسجيل دخول جديد');
                    
                    // مسح الـ Cache ومحاولة تسجيل دخول جديد
                    Cache::forget('asyad_api_token');
                    $newToken = $this->loginAndGetToken();
                    
                    if ($newToken) {
                        // محاولة ثانية بالـ token الجديد
                        return $this->sendOrderToAPI($newToken, $orderData);
                    }
                }

                return [
                    'success' => false,
                    'error' => $responseData['message'] ?? 'Unknown error from external API',
                    'data' => $responseData,
                    'status' => $httpStatus,
                    'http_status' => $httpStatus
                ];
            }

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Network error: ' . $e->getMessage(),
                'http_status' => 500
            ];
        }
    }

    /**
     * مسح الـ token من الـ Cache (للاختبار أو إعادة التعيين)
     * DELETE /api/external-order/clear-token
     */
    public function clearToken()
    {
        try {
            Cache::forget('asyad_api_token');
            
            Log::info('🗑️ تم مسح token من الذاكرة المؤقتة');

            return response()->json([
                'success' => true,
                'message' => 'تم مسح token بنجاح'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في مسح token',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * اختبار الاتصال بـ API الخارجي
     * GET /api/external-order/test-connection
     */
    public function testConnection()
    {
        try {
            // محاولة تسجيل الدخول
            $token = $this->loginAndGetToken();
            
            if ($token) {
                return response()->json([
                    'success' => true,
                    'message' => 'تم الاتصال بنجاح',
                    'data' => [
                        'token_received' => true,
                        'token_length' => strlen($token),
                        'api_base_url' => $this->baseUrl,
                        'username' => $this->username
                    ]
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'فشل في الاتصال',
                    'error' => 'Could not obtain access token'
                ], 401);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في اختبار الاتصال',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * عرض حالة الـ token الحالي
     * GET /api/external-order/token-status
     */
    public function getTokenStatus()
    {
        $cacheKey = 'asyad_api_token';
        $token = Cache::get($cacheKey);
        
        if ($token) {
            // الحصول على TTL (الوقت المتبقي) من الـ Cache
            $ttl = Cache::getStore()->getRedis()->ttl('laravel_cache:' . $cacheKey);
            
            return response()->json([
                'success' => true,
                'data' => [
                    'has_token' => true,
                    'token_length' => strlen($token),
                    'expires_in_seconds' => $ttl > 0 ? $ttl : 0,
                    'expires_in_minutes' => $ttl > 0 ? round($ttl / 60, 2) : 0
                ]
            ]);
        } else {
            return response()->json([
                'success' => true,
                'data' => [
                    'has_token' => false,
                    'token_length' => 0,
                    'expires_in_seconds' => 0,
                    'expires_in_minutes' => 0
                ]
            ]);
        }
    }

    /**
     * تحديث بيانات الشحن للطلب
     * PUT /api/external-order/update-shipping
     */
    public function updateShippingData(Request $request)
    {
        try {
            Log::info('🔄 بدء تحديث بيانات الشحن', [
                'request_data' => $request->all()
            ]);

            // التحقق من وجود order_number
            $orderNumber = $request->input('order_number');
            if (!$orderNumber) {
                return response()->json([
                    'success' => false,
                    'message' => 'order_number مطلوب',
                    'error' => 'order_number is required'
                ], 400);
            }

            // البحث عن الطلب
            $order = Order::where('order_number', $orderNumber)->first();
            
            if (!$order) {
                Log::warning('❌ لم يتم العثور على طلب برقم: ' . $orderNumber);
                return response()->json([
                    'success' => false,
                    'message' => 'لم يتم العثور على طلب بهذا الرقم',
                    'error' => 'Order not found',
                    'order_number' => $orderNumber
                ], 404);
            }

            // إعداد البيانات للتحديث
            $updateData = [];
            
            // قائمة الحقول المسموح بتحديثها
            $allowedFields = [
                'client_order_ref' => 'external_order_ref',
                'order_awb_number' => 'external_awb_number', 
                'external_order_ref' => 'external_order_ref',
                'external_awb_number' => 'external_awb_number',
                'external_item_awb_number' => 'external_item_awb_number',
                'external_reference_id' => 'external_reference_id',
                'consignment_number' => 'consignment_number',
                'external_shipping_details' => 'external_shipping_details',
                'external_request_id' => 'external_request_id'
            ];

            // جمع البيانات للتحديث
            foreach ($allowedFields as $requestField => $dbField) {
                if ($request->has($requestField)) {
                    $value = $request->input($requestField);
                    
                    // معالجة خاصة للـ JSON
                    if ($dbField === 'external_shipping_details' && is_array($value)) {
                        $updateData[$dbField] = json_encode($value);
                    } else {
                        $updateData[$dbField] = $value;
                    }
                }
            }

            // إضافة shipped_at إذا لم تكن موجودة وتم تحديث بيانات الشحن
            if (!empty($updateData) && !$order->shipped_at) {
                $updateData['shipped_at'] = now();
            }

            if (empty($updateData)) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا توجد بيانات صالحة للتحديث',
                    'error' => 'No valid data to update'
                ], 400);
            }

            // تنفيذ التحديث
            $order->update($updateData);

            Log::info('✅ تم تحديث بيانات الشحن بنجاح', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'updated_fields' => array_keys($updateData),
                'awb_number' => $updateData['external_awb_number'] ?? null
            ]);

            // إرجاع البيانات المحدثة
            $order->refresh();

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث بيانات الشحن بنجاح',
                'data' => [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'external_order_ref' => $order->external_order_ref,
                    'external_awb_number' => $order->external_awb_number,
                    'external_item_awb_number' => $order->external_item_awb_number,
                    'external_reference_id' => $order->external_reference_id,
                    'consignment_number' => $order->consignment_number,
                    'external_shipping_details' => $order->external_shipping_details ? json_decode($order->external_shipping_details, true) : null,
                    'external_request_id' => $order->external_request_id,
                    'shipped_at' => $order->shipped_at,
                    'status' => $order->status,
                    'updated_at' => $order->updated_at
                ],
                'updated_fields' => array_keys($updateData)
            ]);

        } catch (\Exception $e) {
            Log::error('💥 خطأ في تحديث بيانات الشحن: ' . $e->getMessage(), [
                'order_number' => $orderNumber ?? 'N/A',
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث بيانات الشحن',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * حفظ بيانات الشحن في آخر طلب محلي
     * @param array $orderData - بيانات الطلب المرسل للـ API الخارجي
     * @param array $externalResponse - استجابة API الخارجي
     * @return bool
     */
    private function saveShippingDataToOrder(array $orderData, array $externalResponse): bool
    {
        try {
            // البحث عن آخر طلب تم إنشاؤه في قاعدة البيانات
            $order = Order::latest('created_at')->first();
            
            if (!$order) {
                Log::warning('❌ لا توجد طلبات في قاعدة البيانات لحفظ بيانات الشحن');
                return false;
            }

            $clientOrderRef = $orderData['ClientOrderRef'] ?? 'غير محدد';
            
            Log::info('📦 سيتم حفظ بيانات الشحن في آخر طلب', [
                'target_order_id' => $order->id,
                'target_order_number' => $order->order_number,
                'external_client_ref' => $clientOrderRef,
                'order_created_at' => $order->created_at
            ]);

            // استخراج البيانات من الاستجابة الخارجية
            $responseData = $externalResponse['data'] ?? [];
            $details = $responseData['details'] ?? [];

            // تحديث الطلب ببيانات الشحن الجديدة
            $updateData = [
                'external_order_ref' => $responseData['ClientOrderRef'] ?? $clientOrderRef,
                'external_awb_number' => $responseData['order_awb_number'] ?? $details['order_awb_number'] ?? null,
                'external_item_awb_number' => $details['item_awb_number'] ?? null,
                'external_reference_id' => $details['reference_id'] ?? null,
                'consignment_number' => $details['consignment_number'] ?? null,
                'external_shipping_details' => json_encode($externalResponse),
                'external_request_id' => $externalResponse['request_id'] ?? null,
                'shipped_at' => now(),
                'status' => 'shipped' // تحديث حالة الطلب إلى "تم الشحن"
            ];

            $order->update($updateData);

            Log::info('✅ تم حفظ بيانات الشحن في آخر طلب بنجاح', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'external_awb_number' => $updateData['external_awb_number'],
                'external_client_ref' => $clientOrderRef,
                'consignment_number' => $updateData['consignment_number'],
                'external_reference_id' => $updateData['external_reference_id']
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('❌ خطأ في حفظ بيانات الشحن في آخر طلب: ' . $e->getMessage(), [
                'external_client_ref' => $clientOrderRef ?? 'N/A',
                'trace' => $e->getTraceAsString()
            ]);

            return false;
        }
     }

    /**
     * تحديث بيانات الطلب مباشرة بناءً على order_id
     */
    public function updateOrderData(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_id' => 'required|integer|exists:orders,id',
                'ClientOrderRef' => 'nullable|string',
                'order_awb_number' => 'nullable|string',
                'type_of_order' => 'nullable|string',
                'order_number' => 'nullable|string',
                'Total_Number_of_Packages_in_Shipment' => 'nullable|string',
                'consignment_number' => 'nullable|string',
                'item_awb_number' => 'nullable|string',
                'reference_id' => 'nullable|string',
                'request_id' => 'nullable|string',
                'external_api_status' => 'nullable|integer'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'فشل في التحقق من البيانات',
                    'errors' => $validator->errors()
                ], 422);
            }

            $orderId = $request->input('order_id');
            $order = Order::find($orderId);

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'الطلب غير موجود'
                ], 404);
            }

            Log::info('🔄 تحديث بيانات طلب مباشرة', [
                'order_id' => $orderId,
                'order_number' => $order->order_number,
                'client_order_ref' => $request->input('ClientOrderRef'),
                'awb_number' => $request->input('order_awb_number')
            ]);

            // إعداد البيانات للتحديث
            $updateData = [];

            // mapping البيانات الواردة إلى حقول قاعدة البيانات
            $fieldMapping = [
                'ClientOrderRef' => 'external_order_ref',
                'order_awb_number' => 'external_awb_number',
                'item_awb_number' => 'external_item_awb_number',
                'reference_id' => 'external_reference_id',
                'consignment_number' => 'consignment_number',
                'request_id' => 'external_request_id'
            ];

            // تطبيق التحديثات المباشرة
            foreach ($fieldMapping as $requestField => $dbField) {
                if ($request->has($requestField) && !is_null($request->input($requestField))) {
                    $updateData[$dbField] = $request->input($requestField);
                }
            }

            // إنشاء JSON للبيانات الإضافية
            $additionalData = [];
            $additionalFields = ['type_of_order', 'order_number', 'Total_Number_of_Packages_in_Shipment', 'external_api_status'];
            
            foreach ($additionalFields as $field) {
                if ($request->has($field) && !is_null($request->input($field))) {
                    $additionalData[$field] = $request->input($field);
                }
            }

            // دمج البيانات الإضافية مع البيانات الموجودة في external_shipping_details
            if (!empty($additionalData)) {
                $existingDetails = $order->external_shipping_details ? json_decode($order->external_shipping_details, true) : [];
                $mergedDetails = array_merge($existingDetails, $additionalData);
                $updateData['external_shipping_details'] = json_encode($mergedDetails);
            }

            // إضافة تاريخ التحديث
            $updateData['shipped_at'] = now();

            // تحديث الطلب
            $order->update($updateData);

            Log::info('✅ تم تحديث بيانات الطلب بنجاح', [
                'order_id' => $orderId,
                'order_number' => $order->order_number,
                'updated_fields' => array_keys($updateData),
                'external_order_ref' => $updateData['external_order_ref'] ?? null,
                'external_awb_number' => $updateData['external_awb_number'] ?? null,
                'consignment_number' => $updateData['consignment_number'] ?? null
            ]);

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث بيانات الطلب بنجاح',
                'data' => [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'external_order_ref' => $order->external_order_ref,
                    'external_awb_number' => $order->external_awb_number,
                    'external_item_awb_number' => $order->external_item_awb_number,
                    'external_reference_id' => $order->external_reference_id,
                    'consignment_number' => $order->consignment_number,
                    'external_request_id' => $order->external_request_id,
                    'status' => $order->status,
                    'shipped_at' => $order->shipped_at,
                    'updated_at' => $order->updated_at
                ],
                'updated_fields' => array_keys($updateData)
            ]);

        } catch (\Exception $e) {
            Log::error('❌ خطأ في تحديث بيانات الطلب مباشرة: ' . $e->getMessage(), [
                'order_id' => $request->input('order_id'),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث بيانات الطلب',
                'error' => $e->getMessage()
            ], 500);
        }
    }

} 