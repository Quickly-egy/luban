<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPackage;
use App\Models\Client;
use App\Models\Product;
use App\Models\Package;
use App\Models\ClientAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Schema;
use App\Services\TabbyService;
use App\Services\MyFatoorahService;
use Illuminate\Http\JsonResponse;
use App\Models\WarehouseProduct;
use Illuminate\Support\Facades\Http;

class OrderController extends Controller
{
    private $tabbyService;
    private $myfatoorahService;

    public function __construct(TabbyService $tabbyService, MyFatoorahService $myfatoorahService)
    {
        $this->tabbyService = $tabbyService;
        $this->myfatoorahService = $myfatoorahService;
    }

    /**
     * إنشاء طلب جديد
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        try {
            // التحقق من صحة البيانات
            $validator = Validator::make($request->all(), [
                'client_id' => 'required|exists:clients,id',
                'address' => 'required|array',
                'address.address_line1' => 'required|string|max:255',
                'address.address_line2' => 'nullable|string|max:255',
                'address.city' => 'required|string|max:100',
                'address.state' => 'required|string|max:100',
                'address.postal_code' => 'required|string|max:20',
                'address.country' => 'required|string|max:100',
                'items' => 'required|array|min:1',
                'items.*.type' => 'required|in:product,package',
                'items.*.id' => 'required|integer',
                'items.*.quantity' => 'required|integer|min:1',
                'items.*.unit_price' => 'required|numeric|min:0',
                'shipping_cost' => 'required|numeric|min:0',
                'fees' => 'required|numeric|min:0',
                'payment_method' => 'required|in:tabby,cash,myfatoorah',
                'notes' => 'nullable|string|max:1000'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            // التحقق من وجود العميل
            $client = Client::find($request->client_id);
            if (!$client || !$client->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'العميل غير موجود أو غير مفعل'
                ], 404);
            }

            // استخراج بيانات العنوان من الطلب
            $addressData = $request->address;
            
            // التحقق من وجود بيانات العنوان
            if (!$addressData || !is_array($addressData)) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات العنوان مطلوبة'
                ], 422);
            }

            // فصل المنتجات والباقات
            $productItems = collect($request->items)->where('type', 'product')->values();
            $packageItems = collect($request->items)->where('type', 'package')->values();

            // التحقق من المنتجات وتوفر المخزون
            if ($productItems->isNotEmpty()) {
                $productIds = $productItems->pluck('id')->toArray();
                $products = Product::whereIn('id', $productIds)
                                 ->where('is_available', true)
                                 ->get();

                if ($products->count() !== count($productIds)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'بعض المنتجات غير موجودة أو غير متوفرة'
                    ], 404);
                }

                // التحقق من توفر المخزون في المخزن رقم 4 فقط
                foreach ($productItems as $item) {
                    $product = $products->firstWhere('id', $item['id']);
                    $warehouseProduct = WarehouseProduct::where('product_id', $product->id)
                        ->where('warehouse_id', 4)
                        ->whereRaw('quantity - sold_units >= ?', [$item['quantity']])
                        ->first();
                    if (!$warehouseProduct) {
                        return response()->json([
                            'success' => false,
                            'message' => 'المخزون غير كافٍ للمنتج: ' . $product->name . ' في المخزن الرئيسي'
                        ], 400);
                    }
                }
            }

            // التحقق من الباقات
            if ($packageItems->isNotEmpty()) {
                $packageIds = $packageItems->pluck('id')->toArray();
                $packages = Package::whereIn('id', $packageIds)
                                 ->where('is_active', true)
                                 ->get();

                if ($packages->count() !== count($packageIds)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'بعض الباقات غير موجودة أو غير متوفرة'
                    ], 404);
                }
            }

            // بدء المعاملة لضمان سلامة البيانات
            DB::beginTransaction();

            // إنشاء رقم الطلب
            $orderNumber = 'ORD-' . date('Ymd') . '-' . str_pad(Order::count() + 1, 3, '0', STR_PAD_LEFT);

            // إنشاء الطلب
            $order = Order::create([
                'order_number' => $orderNumber,
                'client_id' => $request->client_id,
                'address_line1' => $addressData['address_line1'],
                'address_line2' => $addressData['address_line2'] ?? null,
                'city' => $addressData['city'],
                'state' => $addressData['state'],
                'postal_code' => $addressData['postal_code'],
                'country' => $addressData['country'],
                'shipping_cost' => $request->shipping_cost,
                'fees' => $request->fees,
                'payment_method' => $request->payment_method,
                'status' => $request->payment_method === 'cash' ? 'confirmed' : 'pending',
                'notes' => $request->notes
            ]);

            $totalAmount = 0;
            $orderItemsData = [];
            $orderPackagesData = [];

            // إضافة المنتجات وتحديث المخزون
            foreach ($productItems as $item) {
                $product = $products->firstWhere('id', $item['id']);
                $quantity = $item['quantity'];
                $unitPrice = $item['unit_price'];
                $totalPrice = $quantity * $unitPrice;

                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_price' => $totalPrice
                ]);

                // خصم الكمية من المخزن رقم 4 فقط
                $success = $this->reduceProductStock($product, $quantity);
                if (!$success) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'فشل في تحديث المخزون للمنتج: ' . $product->name
                    ], 400);
                }

                $totalAmount += $totalPrice;

                $orderItemsData[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_price' => $totalPrice
                ];
            }

            // إضافة الباقات
            foreach ($packageItems as $item) {
                $package = $packages->firstWhere('id', $item['id']);
                $quantity = $item['quantity'];
                $unitPrice = $item['unit_price'];
                $totalPrice = $quantity * $unitPrice;

                $orderPackage = OrderPackage::create([
                    'order_id' => $order->id,
                    'package_id' => $package->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_price' => $totalPrice
                ]);

                $totalAmount += $totalPrice;

                $orderPackagesData[] = [
                    'package_id' => $package->id,
                    'package_name' => $package->name,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_price' => $totalPrice
                ];
            }

            // تحديث إجمالي مبلغ الطلب والمبلغ النهائي
            $finalAmount = $totalAmount + $request->shipping_cost + $request->fees;
            $order->update([
                'total_amount' => $totalAmount,
                'final_amount' => $finalAmount
            ]);

            // إذا كان الدفع عن طريق تابي، إنشاء جلسة دفع
            $paymentData = null;
            if ($request->payment_method === 'tabby') {
                $tabbyResponse = $this->tabbyService->createCheckoutSession($order, $client);
                
                if (!$tabbyResponse['success']) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'فشل في إنشاء جلسة الدفع مع تابي',
                        'errors' => $tabbyResponse['errors']
                    ], 422);
                }

                $paymentData = [
                    'tabby_payment_id' => $tabbyResponse['payment_id'],
                    'tabby_checkout_url' => $tabbyResponse['checkout_url']
                ];

                $order->update($paymentData);
            }
            // إذا كان الدفع عن طريق MyFatoorah
            else if ($request->payment_method === 'myfatoorah') {
                \Log::channel('daily')->info('=== Starting MyFatoorah Payment Process ===');
                \Log::channel('daily')->info('Order details:', [
                    'order_id' => $order->id,
                    'amount' => $order->final_amount,
                    'currency' => $order->currency ?? 'SAR',
                    'customer_name' => $client->first_name . ' ' . $client->last_name,
                    'customer_email' => $client->email,
                    'customer_phone' => str_replace('966', '', $client->phone)
                ]);
                
                try {
                    \Log::channel('daily')->info('Calling MyFatoorahService->createPaymentUrl...');
                    
                    $amount = (float) $order->final_amount;
                    $currency = $order->currency ?? 'SAR';
                    $customerName = $client->first_name . ' ' . $client->last_name;
                    $customerEmail = $client->email;
                    $customerPhone = str_replace('966', '', $client->phone);
                    $callbackUrl = url('/api/payments/callback');
                    $errorUrl = url('/api/payments/error');

                    \Log::channel('daily')->info('MyFatoorah request parameters:', [
                        'amount' => $amount,
                        'currency' => $currency,
                        'customerName' => $customerName,
                        'customerEmail' => $customerEmail,
                        'customerPhone' => $customerPhone,
                        'callbackUrl' => $callbackUrl,
                        'errorUrl' => $errorUrl
                    ]);

                    $myfatoorahResponse = $this->myfatoorahService->createPaymentUrl(
                        $amount,
                        $currency,
                        $customerName,
                        $customerEmail,
                        $customerPhone,
                        $callbackUrl,
                        $errorUrl
                    );

                    \Log::info('MyFatoorah Response:', $myfatoorahResponse);

                    if (!isset($myfatoorahResponse['success']) || !$myfatoorahResponse['success']) {
                        throw new \Exception(isset($myfatoorahResponse['message']) ? $myfatoorahResponse['message'] : 'Unknown error from MyFatoorah');
                    }

                    if (!isset($myfatoorahResponse['data']['InvoiceURL'])) {
                        throw new \Exception('Invoice URL not found in MyFatoorah response');
                    }

                    $paymentData = [
                        'myfatoorah_payment_url' => $myfatoorahResponse['data']['InvoiceURL'],
                        'myfatoorah_invoice_id' => $myfatoorahResponse['data']['InvoiceId'] ?? null
                    ];

                    \Log::info('Updating order with payment data:', [
                        'order_id' => $order->id,
                        'payment_data' => $paymentData
                    ]);

                    // تحديث الطلب مباشرة في قاعدة البيانات
                    DB::table('orders')
                        ->where('id', $order->id)
                        ->update($paymentData);

                    // تحديث الكائن في الذاكرة
                    $order->myfatoorah_payment_url = $paymentData['myfatoorah_payment_url'];
                    $order->myfatoorah_invoice_id = $paymentData['myfatoorah_invoice_id'];

                } catch (\Exception $e) {
                    \Log::error('Error creating MyFatoorah payment:', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                    
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'فشل في إنشاء رابط الدفع',
                        'error' => $e->getMessage()
                    ], 422);
                }
            }

            // تأكيد المعاملة
            DB::commit();

            // تحميل العلاقات المطلوبة
            $order->load(['orderItems.product', 'orderPackages.package', 'clientAddress']);

            $response = [
                'status' => 'success',
                'message' => 'Account and order created successfully',
                'data' => [
                    'client' => [
                        'first_name' => $client->first_name,
                        'last_name' => $client->last_name,
                        'email' => $client->email,
                        'phone' => $client->phone,
                        'country' => $client->country,
                        'updated_at' => $client->updated_at,
                        'created_at' => $client->created_at,
                        'id' => $client->id
                    ],
                    'password' => $client->password,
                    'address' => [
                        'address_line1' => $order->address_line1,
                        'address_line2' => $order->address_line2,
                        'country' => $order->country,
                        'city' => $order->city,
                        'is_default' => true,
                        'client_id' => $client->id,
                        'updated_at' => $order->updated_at,
                        'created_at' => $order->created_at,
                        'id' => $order->id
                    ],
                    'order' => [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'payment_method' => $order->payment_method,
                        'currency' => $order->currency,
                        'total_amount' => $order->total_amount,
                        'shipping_cost' => $order->shipping_cost,
                        'fees' => $order->fees,
                        'final_amount' => $order->final_amount,
                        'client_id' => $client->id,
                        'client_address_id' => $order->client_address_id,
                        'status' => $order->status,
                        'internal_status' => $order->internal_status,
                        'created_at' => $order->created_at,
                        'updated_at' => $order->updated_at,
                        'myfatoorah_payment_url' => $order->myfatoorah_payment_url,
                        'myfatoorah_invoice_id' => $order->myfatoorah_invoice_id,
                        'order_items' => $order->orderItems,
                        'order_packages' => $order->orderPackages,
                        'client_address' => $order->clientAddress
                    ]
                ]
            ];

            // إضافة بيانات الدفع إذا كانت موجودة
            if ($paymentData) {
                \Log::info('Adding payment data to response:', [
                    'payment_method' => $request->payment_method,
                    'payment_data' => $paymentData
                ]);

                if ($request->payment_method === 'tabby') {
                    $response['data']['order']['tabby_payment_id'] = $paymentData['tabby_payment_id'];
                    $response['data']['order']['tabby_checkout_url'] = $paymentData['tabby_checkout_url'];
                } else if ($request->payment_method === 'myfatoorah') {
                    $response['data']['order'] = array_merge($response['data']['order'], [
                        'myfatoorah_payment_url' => $paymentData['myfatoorah_payment_url'],
                        'myfatoorah_invoice_id' => $paymentData['myfatoorah_invoice_id']
                    ]);
                }
            }

            \Log::info('Final response:', $response);

            return response()->json($response);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إنشاء الطلب',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * عرض طلب محدد
     * 
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        try {
            $order = Order::with([
                'client',
                'orderItems.product',
                'orderPackages.package'
            ])->find($id);
            
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'الطلب غير موجود'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'order' => [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'client' => [
                            'id' => $order->client->id,
                            'name' => $order->client->first_name . ' ' . $order->client->last_name,
                            'email' => $order->client->email,
                            'phone' => $order->client->phone
                        ],
                        'address' => [
                            'address_line1' => $order->address_line1,
                            'address_line2' => $order->address_line2,
                            'city' => $order->city,
                            'state' => $order->state,
                            'postal_code' => $order->postal_code,
                            'country' => $order->country
                        ],
                        'products' => $order->orderItems->map(function ($item) {
                            return [
                                'product_id' => $item->product->id,
                                'product_name' => $item->product->name,
                                'quantity' => $item->quantity,
                                'unit_price' => $item->unit_price,
                                'total_price' => $item->total_price
                            ];
                        }),
                        'packages' => $order->orderPackages->map(function ($item) {
                            return [
                                'package_id' => $item->package->id,
                                'package_name' => $item->package->name,
                                'quantity' => $item->quantity,
                                'unit_price' => $item->unit_price,
                                'total_price' => $item->total_price
                            ];
                        }),
                        'total_amount' => $order->total_amount,
                        'shipping_cost' => $order->shipping_cost,
                        'fees' => $order->fees,
                        'final_amount' => $order->final_amount,
                        'payment_method' => $order->payment_method,
                        'status' => $order->status,
                        'internal_status' => $order->internal_status,
                        'internal_status_label' => $order->internal_status_label,
                        'notes' => $order->notes,
                        'created_at' => $order->created_at->format('Y-m-d H:i:s')
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب الطلب',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * عرض جميع طلبات عميل محدد
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getClientOrders(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'client_id' => 'required|exists:clients,id'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'معرف العميل مطلوب',
                    'errors' => $validator->errors()
                ], 422);
            }

            $orders = Order::with([
                    'orderItems.product:id,name,sku',
                    'orderPackages.package:id,name',
                    'clientAddress'
                ])
                ->where('client_id', $request->client_id)
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'orders' => $orders->map(function ($order) {
                        return [
                            'id' => $order->id,
                            'order_number' => $order->order_number,
                            'items' => $order->orderItems->map(function ($item) {
                                return [
                                    'product_id' => $item->product->id,
                                    'product_name' => $item->product->name,
                                    'product_sku' => $item->product->sku,
                                    'quantity' => $item->quantity,
                                    'unit_price' => $item->unit_price,
                                    'total_price' => $item->total_price
                                ];
                            }),
                            'packages' => $order->orderPackages->map(function ($item) {
                                return [
                                    'package_id' => $item->package->id,
                                    'package_name' => $item->package->name,
                                    'quantity' => $item->quantity,
                                    'unit_price' => $item->unit_price,
                                    'total_price' => $item->total_price
                                ];
                            }),
                            'total_amount' => $order->total_amount,
                            'shipping_cost' => $order->shipping_cost,
                            'fees' => $order->fees,
                            'final_amount' => $order->final_amount,
                            'currency' => $order->currency,
                            'payment_method' => $order->payment_method,
                            'status' => $order->status,
                            'notes' => $order->notes,
                            'created_at' => $order->created_at->format('Y-m-d H:i:s')
                        ];
                    })
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب الطلبات',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * تحديث حالة الطلب
     * 
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateStatus(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'status' => 'required|in:pending,confirmed,processing,shipped,delivered,cancelled'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'حالة غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            $order = Order::find($id);
            
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'الطلب غير موجود'
                ], 404);
            }

            $order->update(['status' => $request->status]);

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث حالة الطلب بنجاح',
                'data' => [
                    'order_id' => $order->id,
                    'new_status' => $order->status
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث حالة الطلب',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * عرض قائمة بجميع الطلبات مع إمكانية التصفية
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $query = Order::with([
                'client',
                'orderItems.product:id,name,sku',
                'orderPackages.package:id,name',
                'clientAddress'
            ]);

            // تصفية حسب الحالة
            if ($request->has('status') && $request->status != '') {
                $query->where('status', $request->status);
            }

            // تصفية حسب الحالة الداخلية
            if ($request->has('internal_status') && $request->internal_status != '') {
                $query->where('internal_status', $request->internal_status);
            }

            // تصفية حسب العميل
            if ($request->has('client_id') && $request->client_id != '') {
                $query->where('client_id', $request->client_id);
            }

            // تصفية حسب التاريخ
            if ($request->has('date_from') && $request->date_from != '') {
                $query->whereDate('created_at', '>=', $request->date_from);
            }

            if ($request->has('date_to') && $request->date_to != '') {
                $query->whereDate('created_at', '<=', $request->date_to);
            }

            // الترتيب
            $sortBy = $request->get('sort_by', 'created_at');
            $sortDirection = $request->get('sort_direction', 'desc');
            
            $validSortFields = ['id', 'total_amount', 'status', 'created_at'];
            if (in_array($sortBy, $validSortFields)) {
                $query->orderBy($sortBy, $sortDirection);
            }

            // الصفحات
            $perPage = min($request->get('per_page', 15), 50); // حد أقصى 50 عنصر لكل صفحة
            $orders = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => [
                    'orders' => $orders->items(),
                    'pagination' => [
                        'current_page' => $orders->currentPage(),
                        'per_page' => $orders->perPage(),
                        'total' => $orders->total(),
                        'last_page' => $orders->lastPage(),
                        'from' => $orders->firstItem(),
                        'to' => $orders->lastItem()
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب الطلبات',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * تقليل المخزون للمنتج من أول مخزن متاح
     * 
     * @param Product $product
     * @param int $quantity
     * @return bool
     */
    private function reduceProductStock(Product $product, int $quantity): bool
    {
        try {
            $warehouseProduct = WarehouseProduct::where('product_id', $product->id)
                ->where('warehouse_id', 4)
                ->whereRaw('quantity - sold_units >= ?', [$quantity])
                ->first();
            if (!$warehouseProduct) {
                return false;
            }
            // زيادة المباع ونقصان المتاح في نفس الوقت
            $warehouseProduct->increment('sold_units', $quantity);
            $warehouseProduct->decrement('quantity', $quantity);
            return true;
        } catch (\Exception $e) {
            \Log::error('خطأ في تقليل المخزون: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * تحديث حالة الدفع عبر تابي
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function updateTabbyPaymentStatus(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'tabby_payment_id' => 'required|string',
                'status' => 'required|in:success,failed'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            // البحث عن الطلب بواسطة معرف الدفع تابي
            $order = Order::with(['orderItems.product', 'orderPackages.package'])
                         ->where('tabby_payment_id', $request->tabby_payment_id)
                         ->first();

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'الطلب غير موجود'
                ], 404);
            }

            // تحديث حالة الطلب
            if ($request->status === 'success') {
                DB::beginTransaction();
                try {
                    // تحديث المخزون لكل منتج في الطلب
                    // تم نقل هذا المنطق لدالة store ولن يتكرر هنا

                    $order->status = 'confirmed';
                    $order->save();
                    DB::commit();

                    // تجهيز تفاصيل المنتجات
                    $items = [];
                    
                    // إضافة المنتجات
                    foreach ($order->orderItems as $item) {
                        $items[] = [
                            'نوع العنصر' => 'منتج',
                            'اسم المنتج' => $item->product->name,
                            'الكمية' => $item->quantity,
                            'سعر القطعة' => number_format($item->unit_price, 2) . ' ريال',
                            'المجموع' => number_format($item->total_price, 2) . ' ريال'
                        ];
                    }

                    // إضافة الباقات
                    foreach ($order->orderPackages as $package) {
                        $items[] = [
                            'نوع العنصر' => 'باقة',
                            'اسم الباقة' => $package->package->name,
                            'الكمية' => $package->quantity,
                            'سعر الباقة' => number_format($package->unit_price, 2) . ' ريال',
                            'المجموع' => number_format($package->total_price, 2) . ' ريال'
                        ];
                    }

                    return response()->json([
                        'success' => true,
                        'message' => 'تم تأكيد الطلب بنجاح',
                        'data' => [
                            'تفاصيل الطلب' => [
                                'رقم الطلب' => $order->order_number,
                                'تاريخ الطلب' => $order->created_at->format('Y-m-d H:i:s'),
                                'المبلغ الإجمالي' => number_format($order->total_amount, 2) . ' ريال',
                                'تكلفة الشحن' => number_format($order->shipping_cost, 2) . ' ريال',
                                'رسوم إضافية' => number_format($order->fees, 2) . ' ريال',
                                'المبلغ النهائي' => number_format($order->final_amount, 2) . ' ريال'
                            ],
                            'المنتجات والباقات' => $items
                        ]
                    ]);

                } catch (\Exception $e) {
                    DB::rollBack();
                    throw $e;
                }
            } else {
                $order->status = 'failed';
                $order->save();

                return response()->json([
                    'success' => false,
                    'message' => 'فشلت عملية الدفع'
                ]);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث حالة الطلب',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * تحديث الحالة الداخلية للطلب
     * 
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function updateInternalStatus(Request $request, int $id): JsonResponse
    {
        try {
            // التحقق من وجود الطلب
            $order = Order::with(['client', 'orderItems.product', 'orderPackages.package'])->find($id);
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'الطلب غير موجود'
                ], 404);
            }

            // التحقق من صحة البيانات
            $validator = Validator::make($request->all(), [
                'internal_status' => 'required|in:preparing,shipped,completed,cancelled',
                'admin_id' => 'required|exists:admins,id',
                'note' => 'nullable|string|max:500'
            ], [
                'internal_status.required' => 'الحالة الداخلية مطلوبة',
                'internal_status.in' => 'الحالة الداخلية غير صحيحة',
                'admin_id.required' => 'معرف الإدمن مطلوب',
                'admin_id.exists' => 'الإدمن غير موجود',
                'note.max' => 'الملاحظة يجب أن تكون أقل من 500 حرف'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            $oldStatus = $order->internal_status;
            $newStatus = $request->internal_status;

            // تحديث الحالة الداخلية
            $order->internal_status = $newStatus;
            $order->save();

            // إضافة ملاحظة تلقائية عن تغيير الحالة إذا لم يتم إدخال ملاحظة
            $noteText = $request->note ?? "تم تغيير الحالة الداخلية من " . Order::getInternalStatuses()[$oldStatus] . " إلى " . Order::getInternalStatuses()[$newStatus];

            // إنشاء ملاحظة في نظام ملاحظات الإدمن
            if (class_exists(\App\Models\OrderAdminNote::class)) {
                \App\Models\OrderAdminNote::create([
                    'order_id' => $order->id,
                    'admin_id' => $request->admin_id,
                    'note' => $noteText,
                    'type' => 'status_change',
                    'visibility' => 'internal'
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث الحالة الداخلية بنجاح',
                'data' => [
                    'order' => [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'status' => $order->status,
                        'internal_status' => $order->internal_status,
                        'internal_status_label' => $order->internal_status_label,
                        'old_internal_status' => $oldStatus,
                        'old_internal_status_label' => Order::getInternalStatuses()[$oldStatus],
                        'client' => [
                            'id' => $order->client->id,
                            'name' => $order->client->first_name . ' ' . $order->client->last_name,
                            'email' => $order->client->email,
                            'phone' => $order->client->phone
                        ],
                        'total_amount' => $order->total_amount,
                        'final_amount' => $order->final_amount,
                        'updated_at' => $order->updated_at->format('Y-m-d H:i:s')
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث الحالة الداخلية',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * الحصول على الحالات الداخلية المتاحة
     * 
     * @return JsonResponse
     */
    public function getInternalStatuses(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'internal_statuses' => Order::getInternalStatuses()
            ]
        ]);
    }

    /**
     * إحصائيات الطلبات حسب الحالة الداخلية
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function getInternalStatusStatistics(Request $request): JsonResponse
    {
        try {
            $query = Order::query();

            // تصفية حسب التاريخ إذا تم تمريره
            if ($request->has('date_from') && $request->date_from != '') {
                $query->whereDate('created_at', '>=', $request->date_from);
            }

            if ($request->has('date_to') && $request->date_to != '') {
                $query->whereDate('created_at', '<=', $request->date_to);
            }

            // إحصائيات عامة
            $totalOrders = $query->count();
            
            // إحصائيات حسب الحالة الداخلية
            $statistics = [];
            foreach (Order::getInternalStatuses() as $status => $label) {
                $count = (clone $query)->where('internal_status', $status)->count();
                $percentage = $totalOrders > 0 ? round(($count / $totalOrders) * 100, 2) : 0;
                
                $statistics[$status] = [
                    'label' => $label,
                    'count' => $count,
                    'percentage' => $percentage
                ];
            }

            // آخر التحديثات
            $recentUpdates = Order::with(['client:id,first_name,last_name'])
                ->whereDate('updated_at', '>=', now()->subDays(7))
                ->orderBy('updated_at', 'desc')
                ->take(10)
                ->get()
                ->map(function ($order) {
                    return [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'internal_status' => $order->internal_status,
                        'internal_status_label' => $order->internal_status_label,
                        'client_name' => $order->client->first_name . ' ' . $order->client->last_name,
                        'updated_at' => $order->updated_at->format('Y-m-d H:i:s'),
                        'formatted_date' => $order->updated_at->diffForHumans()
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => [
                    'summary' => [
                        'total_orders' => $totalOrders,
                        'date_range' => [
                            'from' => $request->get('date_from', 'جميع التواريخ'),
                            'to' => $request->get('date_to', 'جميع التواريخ')
                        ]
                    ],
                    'statistics' => $statistics,
                    'recent_updates' => $recentUpdates
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب الإحصائيات',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * عرض جميع طلبات العميل المصادق عليه عن طريق التوكن
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getMyOrders(Request $request): JsonResponse
    {
        try {
            // الحصول على العميل المصادق عليه من التوكن
            $client = $request->user();
            
            if (!$client) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بالوصول. يرجى تسجيل الدخول أولاً'
                ], 401);
            }

            // التأكد من أن المستخدم هو عميل وليس أدمن
            if (!$client instanceof \App\Models\Client) {
                return response()->json([
                    'success' => false,
                    'message' => 'هذا API مخصص للعملاء فقط'
                ], 403);
            }

            // معاملات التصفية الاختيارية
            // تحقق من وجود جدول order_packages قبل محاولة تحميل العلاقة
            $withRelations = ['orderItems.product'];
            if (Schema::hasTable('order_packages')) {
                $withRelations[] = 'orderPackages.package';
            }
            
            $query = Order::with($withRelations)
                ->where('client_id', $client->id);

            // تصفية حسب الحالة
            if ($request->has('status') && $request->status != '') {
                $query->where('status', $request->status);
            }

            // تصفية حسب الحالة الداخلية
            if ($request->has('internal_status') && $request->internal_status != '') {
                $query->where('internal_status', $request->internal_status);
            }

            // تصفية حسب التاريخ
            if ($request->has('date_from') && $request->date_from != '') {
                $query->whereDate('created_at', '>=', $request->date_from);
            }

            if ($request->has('date_to') && $request->date_to != '') {
                $query->whereDate('created_at', '<=', $request->date_to);
            }

            // البحث في رقم الطلب
            if ($request->has('order_number') && $request->order_number != '') {
                $query->where('order_number', 'like', '%' . $request->order_number . '%');
            }

            // الترتيب
            $sortBy = $request->get('sort_by', 'created_at');
            $sortDirection = $request->get('sort_direction', 'desc');
            
            $validSortFields = ['id', 'order_number', 'total_amount', 'status', 'created_at'];
            if (in_array($sortBy, $validSortFields)) {
                $query->orderBy($sortBy, $sortDirection);
            }

            // الصفحات
            $perPage = min($request->get('per_page', 10), 20); // حد أقصى 20 عنصر لكل صفحة للعملاء
            $orders = $query->paginate($perPage);

            // تحضير البيانات للإرجاع
            $ordersData = $orders->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'status' => $order->status,
                    'status_label' => $this->getStatusLabel($order->status),
                    'internal_status' => $order->internal_status,
                    'internal_status_label' => $order->internal_status_label,
                    'address' => [
                        'address_line1' => $order->address_line1,
                        'address_line2' => $order->address_line2,
                        'city' => $order->city,
                        'state' => $order->state,
                        'postal_code' => $order->postal_code,
                        'country' => $order->country
                    ],
                    'products' => $order->orderItems->map(function ($item) {
                        if (!$item->product) {
                            return [
                                'product_id' => null,
                                'product_name' => 'منتج محذوف',
                                'product_image' => null,
                                'quantity' => $item->quantity,
                                'unit_price' => number_format($item->unit_price, 2),
                                'total_price' => number_format($item->total_price, 2)
                            ];
                        }
                        
                        return [
                            'product_id' => $item->product->id,
                            'product_name' => $item->product->name,
                            'product_image' => $item->product->main_image,
                            'quantity' => $item->quantity,
                            'unit_price' => number_format($item->unit_price, 2),
                            'total_price' => number_format($item->total_price, 2)
                        ];
                    }),
                    'packages' => $order->orderPackages->map(function ($item) {
                        if (!$item->package) {
                            return [
                                'package_id' => null,
                                'package_name' => 'باقة محذوفة',
                                'package_description' => null,
                                'quantity' => $item->quantity,
                                'unit_price' => number_format($item->unit_price, 2),
                                'total_price' => number_format($item->total_price, 2)
                            ];
                        }
                        
                        return [
                            'package_id' => $item->package->id,
                            'package_name' => $item->package->name,
                            'package_description' => $item->package->description,
                            'quantity' => $item->quantity,
                            'unit_price' => number_format($item->unit_price, 2),
                            'total_price' => number_format($item->total_price, 2)
                        ];
                    }),
                    'total_amount' => number_format($order->total_amount, 2),
                    'shipping_cost' => number_format($order->shipping_cost, 2),
                    'fees' => number_format($order->fees, 2),
                    'final_amount' => number_format($order->final_amount, 2),
                    'payment_method' => $order->payment_method,
                    'notes' => $order->notes,
                    'created_at' => $order->created_at->format('Y-m-d H:i:s'),
                    'formatted_date' => $order->created_at->diffForHumans(),
                    'can_cancel' => $this->canCancelOrder($order),
                    'tracking_available' => in_array($order->status, ['processing', 'shipped'])
                ];
            });

            // إحصائيات سريعة للعميل
            $statistics = [
                'total_orders' => $orders->total(),
                'pending_orders' => Order::where('client_id', $client->id)->where('status', 'pending')->count(),
                'confirmed_orders' => Order::where('client_id', $client->id)->where('status', 'confirmed')->count(),
                'delivered_orders' => Order::where('client_id', $client->id)->where('status', 'delivered')->count(),
                'cancelled_orders' => Order::where('client_id', $client->id)->where('status', 'cancelled')->count(),
                'total_spent' => Order::where('client_id', $client->id)->where('status', 'delivered')->sum('final_amount')
            ];

            return response()->json([
                'success' => true,
                'message' => 'تم جلب طلباتك بنجاح',
                'data' => [
                    'client' => [
                        'id' => $client->id,
                        'name' => $client->first_name . ' ' . $client->last_name,
                        'email' => $client->email,
                        'phone' => $client->phone
                    ],
                    'orders' => $ordersData,
                    'pagination' => [
                        'current_page' => $orders->currentPage(),
                        'per_page' => $orders->perPage(),
                        'total' => $orders->total(),
                        'last_page' => $orders->lastPage(),
                        'from' => $orders->firstItem(),
                        'to' => $orders->lastItem(),
                        'has_more_pages' => $orders->hasMorePages()
                    ],
                    'statistics' => $statistics,
                    'filters_applied' => [
                        'status' => $request->get('status'),
                        'internal_status' => $request->get('internal_status'),
                        'date_from' => $request->get('date_from'),
                        'date_to' => $request->get('date_to'),
                        'order_number' => $request->get('order_number')
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب الطلبات',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * جلب طلب واحد للعميل المصادق عليه
     * 
     * @param Request $request
     * @param int $orderId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getMyOrder(Request $request, $orderId): JsonResponse
    {
        try {
            // الحصول على العميل المصادق عليه من التوكن
            $client = $request->user();
            
            if (!$client) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بالوصول. يرجى تسجيل الدخول أولاً'
                ], 401);
            }

            // التأكد من أن المستخدم هو عميل وليس أدمن
            if (!$client instanceof \App\Models\Client) {
                return response()->json([
                    'success' => false,
                    'message' => 'هذا API مخصص للعملاء فقط'
                ], 403);
            }

            // جلب الطلب مع التأكد من أنه يخص العميل المصادق عليه
            $order = Order::with([
                'client',
                'orderItems.product',
                'orderPackages.package'
            ])
            ->where('id', $orderId)
            ->where('client_id', $client->id)
            ->first();
            
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'الطلب غير موجود أو لا تملك صلاحية للوصول إليه'
                ], 404);
            }

            // تحضير بيانات الطلب
            $orderData = [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status,
                'status_label' => $this->getStatusLabel($order->status),
                'internal_status' => $order->internal_status,
                'internal_status_label' => $order->internal_status_label,
                'client' => $order->client ? [
                    'id' => $order->client->id,
                    'name' => $order->client->first_name . ' ' . $order->client->last_name,
                    'email' => $order->client->email,
                    'phone' => $order->client->phone
                ] : null,
                'address' => [
                    'address_line1' => $order->address_line1,
                    'address_line2' => $order->address_line2,
                    'city' => $order->city,
                    'state' => $order->state,
                    'postal_code' => $order->postal_code,
                    'country' => $order->country
                ],
                'products' => $order->orderItems->map(function ($item) {
                    if (!$item->product) {
                        return [
                            'product_id' => null,
                            'product_name' => 'منتج محذوف',
                            'product_description' => null,
                            'product_image' => null,
                            'product_gallery' => null,
                            'quantity' => $item->quantity,
                            'unit_price' => number_format($item->unit_price, 2),
                            'total_price' => number_format($item->total_price, 2)
                        ];
                    }
                    
                    return [
                        'product_id' => $item->product->id,
                        'product_name' => $item->product->name,
                        'product_description' => $item->product->description,
                        'product_image' => $item->product->main_image,
                        'product_gallery' => $item->product->gallery,
                        'quantity' => $item->quantity,
                        'unit_price' => number_format($item->unit_price, 2),
                        'total_price' => number_format($item->total_price, 2)
                    ];
                }),
                'packages' => $order->orderPackages->map(function ($item) {
                    if (!$item->package) {
                        return [
                            'package_id' => null,
                            'package_name' => 'باقة محذوفة',
                            'package_description' => null,
                            'quantity' => $item->quantity,
                            'unit_price' => number_format($item->unit_price, 2),
                            'total_price' => number_format($item->total_price, 2)
                        ];
                    }
                    
                    return [
                        'package_id' => $item->package->id,
                        'package_name' => $item->package->name,
                        'package_description' => $item->package->description,
                        'quantity' => $item->quantity,
                        'unit_price' => number_format($item->unit_price, 2),
                        'total_price' => number_format($item->total_price, 2)
                    ];
                }),
                'amounts' => [
                    'total_amount' => number_format($order->total_amount, 2),
                    'shipping_cost' => number_format($order->shipping_cost, 2),
                    'fees' => number_format($order->fees, 2),
                    'final_amount' => number_format($order->final_amount, 2),
                    'currency' => 'SAR'
                ],
                'payment_method' => $order->payment_method,
                'notes' => $order->notes,
                'timestamps' => [
                    'created_at' => $order->created_at->format('Y-m-d H:i:s'),
                    'updated_at' => $order->updated_at->format('Y-m-d H:i:s'),
                    'formatted_created_at' => $order->created_at->diffForHumans(),
                    'formatted_updated_at' => $order->updated_at->diffForHumans()
                ],
                'actions' => [
                    'can_cancel' => $this->canCancelOrder($order),
                    'can_track' => in_array($order->status, ['processing', 'shipped']),
                    'can_rate' => $order->status === 'delivered'
                ]
            ];

            return response()->json([
                'success' => true,
                'message' => 'تم جلب بيانات الطلب بنجاح',
                'data' => [
                    'order' => $orderData
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب الطلب',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * إلغاء طلب للعميل المصادق عليه
     * 
     * @param Request $request
     * @param int $orderId
     * @return \Illuminate\Http\JsonResponse
     */
    public function cancelMyOrder(Request $request, $orderId): JsonResponse
    {
        try {
            // الحصول على العميل المصادق عليه من التوكن
            $client = $request->user();
            
            if (!$client) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بالوصول. يرجى تسجيل الدخول أولاً'
                ], 401);
            }

            // التأكد من أن المستخدم هو عميل وليس أدمن
            if (!$client instanceof \App\Models\Client) {
                return response()->json([
                    'success' => false,
                    'message' => 'هذا API مخصص للعملاء فقط'
                ], 403);
            }

            // جلب الطلب مع التأكد من أنه يخص العميل المصادق عليه
            $order = Order::where('id', $orderId)
                         ->where('client_id', $client->id)
                         ->first();
            
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'الطلب غير موجود أو لا تملك صلاحية للوصول إليه'
                ], 404);
            }

            // التحقق من إمكانية إلغاء الطلب
            if (!$this->canCancelOrder($order)) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن إلغاء هذا الطلب في الحالة الحالية',
                    'current_status' => $order->status,
                    'current_status_label' => $this->getStatusLabel($order->status)
                ], 422);
            }

            // التحقق من سبب الإلغاء (اختياري)
            $cancelReason = $request->get('cancel_reason', 'تم الإلغاء بواسطة العميل');

            // تحضير الملاحظة الجديدة - محدودة الطول
            $cancelNote = "ملغى: " . $cancelReason . " - " . now()->format('Y-m-d H:i');
            
            // الحفاظ على أول 500 حرف من الملاحظات القديمة فقط
            $existingNotes = $order->notes ? mb_substr($order->notes, 0, 500) : '';
            
            $newNotes = $existingNotes;
            if ($existingNotes) {
                $newNotes .= "\n---\n";
            }
            $newNotes .= $cancelNote;

            // إلغاء الطلب
            $order->update([
                'status' => 'cancelled',
                'notes' => $newNotes
            ]);

            return response()->json([
                'success' => true,
                'message' => 'تم إلغاء الطلب بنجاح',
                'data' => [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'old_status' => 'pending',
                    'new_status' => 'cancelled',
                    'cancel_reason' => $cancelReason,
                    'cancelled_at' => now()->format('Y-m-d H:i:s')
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إلغاء الطلب',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * حذف طلب بناءً على ID
     */
    public function destroy($id)
    {
        $order = Order::find($id);
        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'الطلب غير موجود'
            ], 404);
        }
        // حذف العناصر المرتبطة
        $order->orderItems()->delete();
        $order->orderPackages()->delete();
        $order->delete();
        return response()->json([
            'success' => true,
            'message' => 'تم حذف الطلب بنجاح'
        ]);
    }

    /**
     * الحصول على تسميات الحالات
     */
    private function getStatusLabel($status): string
    {
        $statusLabels = [
            'pending' => 'في انتظار التأكيد',
            'confirmed' => 'مؤكد',
            'processing' => 'قيد التجهيز',
            'shipped' => 'تم الشحن',
            'delivered' => 'تم التسليم',
            'cancelled' => 'ملغى'
        ];

        return $statusLabels[$status] ?? $status;
    }

    /**
     * التحقق من إمكانية إلغاء الطلب
     */
    private function canCancelOrder($order): bool
    {
        return in_array($order->status, ['pending', 'confirmed']);
    }

    /**
     * تنسيق العنوان
     */
    private function formatAddress($address): string
    {
        if (!$address) return '';

        $parts = array_filter([
            $address->address_line1,
            $address->address_line2,
            $address->city,
            $address->state,
            $address->postal_code,
            $address->country
        ]);

        return implode(', ', $parts);
    }

    /**
     * Download AWB for specific order
     * GET /api/orders/{order}/awb
     */
    public function downloadAwb($orderId): JsonResponse
    {
        try {
            // Find the order
            $order = Order::find($orderId);
            
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found'
                ], 404);
            }
            
            // Check if external AWB number exists
            if (!$order->external_awb_number) {
                return response()->json([
                    'success' => false,
                    'message' => 'External AWB number not available for this order'
                ], 400);
            }
            
            // Call external API
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . env('ASYAD_EXPRESS_TOKEN', 'FjhXgwWu0znA0yTXX4Z35j8oHNY1KEo1'),
                'Cookie' => env('ASYAD_EXPRESS_COOKIE', 'TS0112bcbc=012c413b7e5797d156aff5b52da74bcd3465048711153ba428c3399d7cb58da875c35727da215b4cbb5b78fc4d7b78e2a1bfba3cad')
            ])->get("https://apix.asyadexpress.com/v2/orders/{$order->external_awb_number}/awb");
            
            if ($response->successful()) {
                $data = $response->json();
                
                if ($data['status'] === 200 && isset($data['data']['awb'])) {
                    return response()->json([
                        'success' => true,
                        'data' => [
                            'awb' => $data['data']['awb']
                        ]
                    ]);
                }
                
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid response from external service'
                ], 500);
            }
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch AWB from external service',
                'error' => $response->body()
            ], 500);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while processing the request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Track order using external ASYAD Express API
     */
    public function trackOrder(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_number' => 'required|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $orderNumber = $request->input('order_number');

            // Call external ASYAD Express tracking API
            $response = Http::withHeaders([
                'Authorization' => 'Bearer FjhXgwWu0znA0yTXX4Z35j8oHNY1KEo1',
                'Cookie' => 'TS0112bcbc=012c413b7eb699358c42324ec22833b060e53a38dc7fd659dd90342e29aa1b8e8d16fe0ffe02629fff7532e47b41dbd4b0923edac4'
            ])->get("https://apix.asyadexpress.com/v2/orders/{$orderNumber}/track");

            if ($response->successful()) {
                $data = $response->json();
                
                if ($data['status'] === 200) {
                    return response()->json([
                        'status' => $data['status'],
                        'message' => $data['message'],
                        'data' => $data['data'],
                        'request_id' => $data['request_id'] ?? null
                    ]);
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'Order not found or tracking unavailable',
                        'error' => $data['message'] ?? 'Unknown error'
                    ], 404);
                }
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch tracking information from external service',
                'error' => $response->body()
            ], 500);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while tracking the order',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 