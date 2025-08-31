<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Discount;
use App\Models\Product;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class DiscountController extends Controller
{
    /**
     * عرض جميع الخصومات
     */
    public function index(Request $request): JsonResponse
    {
        // تحميل العلاقات بشكل آمن
        $query = Discount::with(['product', 'package']);

        // تصفية حسب نوع العنصر
        if ($request->has('item_type')) {
            $query->where('item_type', $request->item_type);
        }

        // تصفية حسب المنتج
        if ($request->has('product_id')) {
            $query->forProduct($request->product_id);
        }

        // تصفية حسب الباقة
        if ($request->has('package_id')) {
            $query->forPackage($request->package_id);
        }

        // تصفية حسب الحالة
        if ($request->has('status')) {
            switch ($request->status) {
                case 'active':
                    $query->active();
                    break;
                case 'inactive':
                    $query->where('is_active', false);
                    break;
                case 'valid':
                    $query->validNow();
                    break;
            }
        }

        // البحث بالهاشتاغ
        if ($request->has('hashtag')) {
            $query->withHashtag($request->hashtag);
        }

        // تصفية حسب نوع التوقيت
        if ($request->has('timing_type')) {
            $query->where('timing_type', $request->timing_type);
        }

        // ترتيب النتائج
        $sortBy = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        $query->orderBy($sortBy, $sortDirection);

        // ترقيم النتائج
        $perPage = min($request->get('per_page', 15), 50);
        $discounts = $query->paginate($perPage);

        // تحسين البيانات لتشمل تفاصيل المنتجات والباقات
        $enhancedDiscounts = $discounts->getCollection()->map(function ($discount) {
            return $this->enhanceDiscountWithItemData($discount);
        });

        return response()->json([
            'success' => true,
            'message' => 'تم جلب الخصومات بنجاح',
            'data' => [
                'discounts' => $enhancedDiscounts,
                'pagination' => [
                    'current_page' => $discounts->currentPage(),
                    'last_page' => $discounts->lastPage(),
                    'per_page' => $discounts->perPage(),
                    'total' => $discounts->total(),
                ]
            ]
        ]);
    }

    /**
     * إنشاء خصم جديد
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'item_id' => 'required|integer|min:1', // ID للمنتج أو الباقة - سيتم تحديد النوع تلقائياً
                'hashtags' => 'nullable|array',
                'hashtags.*' => 'string|max:100',
                'discount_type' => ['required', Rule::in(['percentage', 'fixed'])],
                'discount_value' => 'required|numeric|min:0',
                'timing_type' => ['required', Rule::in(['permanent', 'scheduled'])],
                'start_at' => 'nullable|date|after:now',
                'end_at' => 'nullable|date|after:start_at',
                'available_quantity' => 'nullable|integer|min:1',
                'auto_deactivate' => 'boolean',
                'is_active' => 'boolean',
                'country_discounts' => 'nullable|array',
                'country_discounts.*.country_code' => ['required_with:country_discounts', Rule::in(['SA','AE','QA','KW','BH','OM','OTHER'])],
                'country_discounts.*.discount_type' => ['required_with:country_discounts', Rule::in(['percentage', 'fixed'])],
                'country_discounts.*.discount_value' => 'required_with:country_discounts|numeric|min:0',
            ]);

            // البحث الذكي: البحث أولاً في المنتجات، ثم في الباقات
            $itemData = $this->findItemById($validatedData['item_id']);
            
            if (!$itemData) {
                // إذا لم نجد العنصر في كلا المكانين
                $availableProducts = Product::select('id', 'name')->take(5)->get();
                $availablePackages = Package::select('id', 'name')->take(5)->get();
                
                return response()->json([
                    'success' => false,
                    'message' => 'العنصر غير موجود',
                    'errors' => ['item_id' => ['العنصر المحدد غير موجود في المنتجات أو الباقات']],
                    'debug_info' => [
                        'requested_item_id' => $validatedData['item_id'],
                        'search_process' => 'تم البحث في المنتجات ثم في الباقات',
                        'available_products' => $availableProducts,
                        'available_packages' => $availablePackages,
                        'total_products' => Product::count(),
                        'total_packages' => Package::count()
                    ]
                ], 422);
            }

            // تعيين البيانات بناءً على نوع العنصر المكتشف
            $validatedData['item_type'] = $itemData['type'];
            $validatedData['product_id'] = $itemData['type'] === 'product' ? $validatedData['item_id'] : null;
            $validatedData['package_id'] = $itemData['type'] === 'package' ? $validatedData['item_id'] : null;

            // إزالة item_id من البيانات
            unset($validatedData['item_id']);

            // التحقق من صحة البيانات حسب نوع التوقيت
            if ($validatedData['timing_type'] === 'scheduled') {
                if (empty($validatedData['start_at']) || empty($validatedData['end_at'])) {
                    return response()->json([
                        'success' => false,
                        'message' => 'بيانات غير صحيحة',
                        'errors' => ['timing' => ['يجب تحديد تاريخ البداية والنهاية للعروض المحددة الوقت']]
                    ], 422);
                }
            }

            // التحقق من نوع الخصم
            if ($validatedData['discount_type'] === 'percentage' && $validatedData['discount_value'] > 100) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => ['discount_value' => ['نسبة الخصم لا يمكن أن تتجاوز 100%']]
                ], 422);
            }

            // تعيين القيم الافتراضية
            $validatedData['is_active'] = $validatedData['is_active'] ?? true;
            $validatedData['auto_deactivate'] = $validatedData['auto_deactivate'] ?? false;
            $validatedData['used_quantity'] = 0;

            // إنشاء الخصم
            $discount = Discount::create($validatedData);

            // حفظ country_discounts إن وجدت
            if (!empty($validatedData['country_discounts'])) {
                foreach ($validatedData['country_discounts'] as $cd) {
                    $discount->countryValues()->create([
                        'country_code' => $cd['country_code'],
                        'discount_type' => $cd['discount_type'],
                        'discount_value' => $cd['discount_value'],
                    ]);
                }
            }

            // إعادة تحميل البيانات مع العلاقات
            $discount->load(['product', 'package']);

            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء العرض بنجاح',
                'data' => [
                    'discount' => $discount,
                    'item' => $itemData['item'],
                    'item_type' => $discount->item_type,
                    'item_name' => $itemData['item']->name,
                    'status' => $discount->status,
                    'auto_detected_type' => $itemData['type'], // نوع العنصر المكتشف تلقائياً
                    'search_process' => $itemData['found_in'] // مكان العثور على العنصر
                ]
            ], 201);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إنشاء العرض',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * عرض خصم محدد
     */
    public function show(Discount $discount): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'تم جلب بيانات العرض بنجاح',
            'data' => [
                'discount' => $discount
            ]
        ]);
    }

    /**
     * تحديث خصم موجود
     */
    public function update(Request $request, Discount $discount): JsonResponse
    {
        $validatedData = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'hashtags' => 'nullable|array',
            'hashtags.*' => 'string|max:100',
            'discount_type' => ['sometimes', Rule::in(['percentage', 'fixed'])],
            'discount_value' => 'sometimes|numeric|min:0',
            'timing_type' => ['sometimes', Rule::in(['permanent', 'scheduled'])],
            'start_at' => 'nullable|date|after:now',
            'end_at' => 'nullable|date|after:start_at',
            'available_quantity' => 'nullable|integer|min:1',
            'auto_deactivate' => 'boolean',
            'country_discounts' => 'nullable|array',
            'country_discounts.*.country_code' => ['required_with:country_discounts', Rule::in(['SA','AE','QA','KW','BH','OM','OTHER'])],
            'country_discounts.*.discount_type' => ['required_with:country_discounts', Rule::in(['percentage', 'fixed'])],
            'country_discounts.*.discount_value' => 'required_with:country_discounts|numeric|min:0',
        ]);

        // التحقق من نوع الخصم
        if (isset($validatedData['discount_type']) && $validatedData['discount_type'] === 'percentage') {
            $discountValue = $validatedData['discount_value'] ?? $discount->discount_value;
            if ($discountValue > 100) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => ['discount_value' => 'نسبة الخصم لا يمكن أن تتجاوز 100%']
                ], 422);
            }
        }

        $discount->update($validatedData);

        // تحديث أو إنشاء country_discounts إن وجدت
        if (!empty($validatedData['country_discounts'])) {
            foreach ($validatedData['country_discounts'] as $cd) {
                $discount->countryValues()->updateOrCreate(
                    [
                        'country_code' => $cd['country_code'],
                    ],
                    [
                        'discount_type' => $cd['discount_type'],
                        'discount_value' => $cd['discount_value'],
                    ]
                );
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث العرض بنجاح',
            'data' => [
                'discount' => $discount->fresh()->load(['product', 'package', 'usages'])
            ]
        ]);
    }

    /**
     * حذف خصم
     */
    public function destroy(Discount $discount): JsonResponse
    {
        $discount->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم حذف العرض بنجاح'
        ]);
    }

    /**
     * تفعيل خصم
     */
    public function activate(Discount $discount): JsonResponse
    {
        $discount->activate();

        return response()->json([
            'success' => true,
            'message' => 'تم تفعيل العرض بنجاح',
            'data' => [
                'discount' => $discount->fresh()
            ]
        ]);
    }

    /**
     * إيقاف خصم
     */
    public function deactivate(Discount $discount): JsonResponse
    {
        $discount->deactivate();

        return response()->json([
            'success' => true,
            'message' => 'تم إيقاف العرض بنجاح',
            'data' => [
                'discount' => $discount->fresh()
            ]
        ]);
    }

    /**
     * تمديد مدة العرض
     */
    public function extendExpiration(Request $request, Discount $discount): JsonResponse
    {
        $request->validate([
            'end_at' => 'required|date|after:now'
        ]);

        if ($discount->timing_type !== 'scheduled') {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن تمديد العروض الدائمة'
            ], 422);
        }

        $discount->extendExpiration(Carbon::parse($request->end_at));

        return response()->json([
            'success' => true,
            'message' => 'تم تمديد مدة العرض بنجاح',
            'data' => [
                'discount' => $discount->fresh()
            ]
        ]);
    }

    /**
     * إحصائيات استخدام العرض
     */
    public function statistics(Discount $discount): JsonResponse
    {
        $stats = [
            'discount_info' => [
                'id' => $discount->id,
                'name' => $discount->name,
                'product' => $discount->product->name,
                'status' => $discount->status,
                'discount_type' => $discount->discount_type,
                'discount_value' => $discount->discount_value
            ],
            'usage_stats' => $discount->usage_stats,
            'clients_who_used' => $discount->usages()
                ->with('client:id,first_name,last_name,email')
                ->get()
                ->map(function($usage) {
                    return [
                        'client' => $usage->client,
                        'quantity_used' => $usage->quantity_used,
                        'discount_amount' => $usage->discount_amount,
                        'used_at' => $usage->created_at
                    ];
                }),
            'daily_usage' => $discount->usages()
                ->selectRaw('DATE(created_at) as date, COUNT(*) as uses, SUM(quantity_used) as total_quantity, SUM(discount_amount) as total_discount')
                ->groupBy('date')
                ->orderBy('date', 'desc')
                ->limit(30)
                ->get()
        ];

        return response()->json([
            'success' => true,
            'message' => 'تم جلب إحصائيات العرض بنجاح',
            'data' => $stats
        ]);
    }

    /**
     * تطبيق خصم على منتج (للمعاينة فقط)
     */
    public function preview(Request $request, Discount $discount): JsonResponse
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
            'currency' => 'nullable|string|in:usd,omr,bhd,kwd,qar,aed,sar',
            'country_code' => 'nullable|string|size:2'
        ]);

        $currency = $request->get('currency', 'sar');
        $countryCode = $request->get('country_code');

        try {
            $preview = $discount->applyToItem($request->quantity, $currency, $countryCode);

            return response()->json([
                'success' => true,
                'message' => 'تم حساب العرض بنجاح',
                'data' => [
                    'preview' => $preview,
                    'discount_status' => $discount->status,
                    'can_be_used' => $discount->canBeUsed($request->quantity)
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * البحث في الخصومات المتاحة للمنتج
     */
    public function getProductDiscounts(Product $product): JsonResponse
    {
        $discounts = $product->discounts()->validNow()->get();

        return response()->json([
            'success' => true,
            'message' => 'تم جلب عروض المنتج بنجاح',
            'data' => [
                'product' => $product,
                'available_discounts' => $discounts
            ]
        ]);
    }

    /**
     * البحث في الخصومات المتاحة للباقة
     */
    public function getPackageDiscounts(Package $package): JsonResponse
    {
        $discounts = $package->discounts()->validNow()->get();

        return response()->json([
            'success' => true,
            'message' => 'تم جلب عروض الباقة بنجاح',
            'data' => [
                'package' => $package,
                'available_discounts' => $discounts
            ]
        ]);
    }

    /**
     * إنشاء خصم جديد بطريقة ذكية (item_id فقط - يكتشف النوع تلقائياً)
     * هذا method مطابق لـ store() لكن مع اسم مختلف للتوافق مع النظام السابق
     */
    public function createFlexible(Request $request): JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'item_id' => 'required|integer|min:1', // ID للمنتج أو الباقة - سيتم تحديد النوع تلقائياً
                'hashtags' => 'nullable|array',
                'hashtags.*' => 'string|max:100',
                'discount_type' => ['required', Rule::in(['percentage', 'fixed'])],
                'discount_value' => 'required|numeric|min:0',
                'timing_type' => ['required', Rule::in(['permanent', 'scheduled'])],
                'start_at' => 'nullable|date|after:now',
                'end_at' => 'nullable|date|after:start_at',
                'available_quantity' => 'nullable|integer|min:1',
                'auto_deactivate' => 'boolean',
                'is_active' => 'boolean'
            ]);

            // البحث الذكي: البحث أولاً في المنتجات، ثم في الباقات
            $itemData = $this->findItemById($validatedData['item_id']);
            
            if (!$itemData) {
                // إذا لم نجد العنصر في كلا المكانين
                $availableProducts = Product::select('id', 'name')->take(5)->get();
                $availablePackages = Package::select('id', 'name')->take(5)->get();
                
                return response()->json([
                    'success' => false,
                    'message' => 'العنصر غير موجود',
                    'errors' => ['item_id' => ['العنصر المحدد غير موجود في المنتجات أو الباقات']],
                    'debug_info' => [
                        'requested_item_id' => $validatedData['item_id'],
                        'search_process' => 'تم البحث في المنتجات ثم في الباقات',
                        'available_products' => $availableProducts,
                        'available_packages' => $availablePackages,
                        'total_products' => Product::count(),
                        'total_packages' => Package::count()
                    ]
                ], 422);
            }

            // تعيين البيانات بناءً على نوع العنصر المكتشف
            $validatedData['item_type'] = $itemData['type'];
            $validatedData['product_id'] = $itemData['type'] === 'product' ? $validatedData['item_id'] : null;
            $validatedData['package_id'] = $itemData['type'] === 'package' ? $validatedData['item_id'] : null;

            // إزالة item_id من البيانات
            unset($validatedData['item_id']);

            // التحقق من صحة البيانات حسب نوع التوقيت
            if ($validatedData['timing_type'] === 'scheduled') {
                if (empty($validatedData['start_at']) || empty($validatedData['end_at'])) {
                    return response()->json([
                        'success' => false,
                        'message' => 'بيانات غير صحيحة',
                        'errors' => ['timing' => ['يجب تحديد تاريخ البداية والنهاية للعروض المحددة الوقت']]
                    ], 422);
                }
            }

            // التحقق من نوع الخصم
            if ($validatedData['discount_type'] === 'percentage' && $validatedData['discount_value'] > 100) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => ['discount_value' => ['نسبة الخصم لا يمكن أن تتجاوز 100%']]
                ], 422);
            }

            // تعيين القيم الافتراضية
            $validatedData['is_active'] = $validatedData['is_active'] ?? true;
            $validatedData['auto_deactivate'] = $validatedData['auto_deactivate'] ?? false;
            $validatedData['used_quantity'] = 0;

            // إنشاء الخصم
            $discount = Discount::create($validatedData);

            // إعادة تحميل البيانات مع العلاقات
            $discount->load(['product', 'package']);

            // تحميل البيانات الكاملة للعنصر مع علاقاته
            $fullItemData = $this->loadFullItemData($itemData);

            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء العرض بنجاح',
                'data' => [
                    'discount' => $discount,
                    'item' => $fullItemData['item'], // البيانات الكاملة للعنصر
                    'item_type' => $discount->item_type,
                    'item_name' => $fullItemData['item']->name,
                    'status' => $discount->status,
                    'auto_detected_type' => $itemData['type'], // نوع العنصر المكتشف تلقائياً
                    'search_process' => $itemData['found_in'], // مكان العثور على العنصر
                    'item_details' => $fullItemData['details'], // تفاصيل إضافية
                    'existing_discounts' => $fullItemData['existing_discounts'], // الخصومات الموجودة
                    'pricing_info' => $fullItemData['pricing_info'] // معلومات التسعير
                ]
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إنشاء العرض',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * الحصول على خصومات عنصر محدد (منتج أو باقة)
     */
    public function getItemDiscounts(Request $request): JsonResponse
    {
        $validatedData = $request->validate([
            'item_type' => ['required', Rule::in(['product', 'package'])],
            'item_id' => 'required|integer|min:1'
        ]);

        // التحقق من وجود العنصر وجلبه
        if ($validatedData['item_type'] === 'product') {
            $item = Product::find($validatedData['item_id']);
            if (!$item) {
                return response()->json([
                    'success' => false,
                    'message' => 'المنتج غير موجود'
                ], 404);
            }
            $discounts = Discount::forProduct($validatedData['item_id']);
        } else {
            $item = Package::find($validatedData['item_id']);
            if (!$item) {
                return response()->json([
                    'success' => false,
                    'message' => 'الباقة غير موجودة'
                ], 404);
            }
            $discounts = Discount::forPackage($validatedData['item_id']);
        }

        // جلب الخصومات مع التصفية الاختيارية
        $query = $discounts;

        // تصفية حسب الحالة
        if ($request->has('status')) {
            switch ($request->status) {
                case 'active':
                    $query->active();
                    break;
                case 'valid':
                    $query->validNow();
                    break;
            }
        }

        $discountsList = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'message' => 'تم جلب الخصومات بنجاح',
            'data' => [
                'item' => $item,
                'item_type' => $validatedData['item_type'],
                'discounts' => $discountsList,
                'summary' => [
                    'total_discounts' => $discountsList->count(),
                    'active_discounts' => $discountsList->where('status', 'active')->count(),
                    'expired_discounts' => $discountsList->where('status', 'expired')->count()
                ]
            ]
        ]);
    }

    /**
     * تطبيق خصم على عنصر محدد
     */
    public function applyToItem(Request $request, Discount $discount): JsonResponse
    {
        $validatedData = $request->validate([
            'quantity' => 'required|integer|min:1',
            'currency' => 'nullable|string|in:sar,usd,omr,bhd,kwd,qar,aed'
        ]);

        $currency = $validatedData['currency'] ?? 'sar';
        $quantity = $validatedData['quantity'];

        try {
            // التحقق من صحة الخصم
            if (!$discount->canBeUsed($quantity)) {
                return response()->json([
                    'success' => false,
                    'message' => 'هذا العرض غير متاح حالياً أو الكمية المطلوبة غير متوفرة'
                ], 400);
            }

            // حساب الخصم
            $result = $discount->applyToItem($quantity, $currency);

            return response()->json([
                'success' => true,
                'message' => 'تم حساب الخصم بنجاح',
                'data' => [
                    'discount' => $discount,
                    'calculation' => $result,
                    'item_type' => $discount->item_type,
                    'currency' => $currency
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * جلب المنتجات المتاحة لإنشاء خصومات
     */
    public function getAvailableProducts(Request $request): JsonResponse
    {
        $query = Product::query();

        // البحث في المنتجات
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        // تصفية حسب الفئة
        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // تصفية حسب الحالة
        if ($request->has('status')) {
            $query->where('status', $request->status);
        } else {
            // افتراضياً جلب المنتجات النشطة فقط
            $query->where('status', 'active');
        }

        $products = $query->select('id', 'name', 'description', 'price', 'status', 'image')
                          ->orderBy('name')
                          ->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'message' => 'تم جلب المنتجات بنجاح',
            'data' => [
                'products' => $products
            ]
        ]);
    }

    /**
     * جلب الباقات المتاحة لإنشاء خصومات
     */
    public function getAvailablePackages(Request $request): JsonResponse
    {
        $query = Package::query();

        // البحث في الباقات
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // تصفية حسب النوع
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // تصفية حسب الحالة
        if ($request->has('status')) {
            $query->where('status', $request->status);
        } else {
            // افتراضياً جلب الباقات النشطة فقط
            $query->where('status', 'active');
        }

        $packages = $query->select('id', 'name', 'description', 'price', 'status', 'type', 'duration')
                          ->orderBy('name')
                          ->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'message' => 'تم جلب الباقات بنجاح',
            'data' => [
                'packages' => $packages
            ]
        ]);
    }

    /**
     * جلب كل من المنتجات والباقات في استجابة واحدة
     */
    public function getAvailableItems(Request $request): JsonResponse
    {
        $itemType = $request->get('item_type', 'all'); // all, product, package
        $search = $request->get('search');
        $limit = $request->get('limit', 10);

        $result = [];

        if ($itemType === 'all' || $itemType === 'product') {
            $productsQuery = Product::where('status', 'active');
            
            if ($search) {
                $productsQuery->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%");
                });
            }

            $products = $productsQuery->select('id', 'name', 'description', 'price', 'image')
                                     ->orderBy('name')
                                     ->limit($limit)
                                     ->get()
                                     ->map(function($product) {
                                         return [
                                             'id' => $product->id,
                                             'name' => $product->name,
                                             'description' => $product->description,
                                             'price' => $product->price,
                                             'image' => $product->image,
                                             'type' => 'product'
                                         ];
                                     });

            $result['products'] = $products;
        }

        if ($itemType === 'all' || $itemType === 'package') {
            $packagesQuery = Package::where('status', 'active');
            
            if ($search) {
                $packagesQuery->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }

            $packages = $packagesQuery->select('id', 'name', 'description', 'price', 'duration', 'type')
                                     ->orderBy('name')
                                     ->limit($limit)
                                     ->get()
                                     ->map(function($package) {
                                         return [
                                             'id' => $package->id,
                                             'name' => $package->name,
                                             'description' => $package->description,
                                             'price' => $package->price,
                                             'duration' => $package->duration,
                                             'package_type' => $package->type,
                                             'type' => 'package'
                                         ];
                                     });

            $result['packages'] = $packages;
        }

        // دمج النتائج إذا كان المطلوب الكل
        $allItems = [];
        if ($itemType === 'all') {
            $allItems = collect($result['products'] ?? [])
                ->concat($result['packages'] ?? [])
                ->sortBy('name')
                ->values()
                ->take($limit);
        }

                 return response()->json([
             'success' => true,
             'message' => 'تم جلب العناصر بنجاح',
             'data' => [
                 'items' => $itemType === 'all' ? $allItems : $result,
                 'counts' => [
                     'total_products' => Product::where('status', 'active')->count(),
                     'total_packages' => Package::where('status', 'active')->count()
                 ]
             ]
         ]);
     }

     /**
      * البحث الذكي عن عنصر بـ ID
      * يبحث أولاً في المنتجات، وإذا لم يجد شيء يبحث في الباقات
      */
     private function findItemById(int $itemId): ?array
     {
         // البحث أولاً في المنتجات
         $product = Product::find($itemId);
         if ($product) {
             return [
                 'item' => $product,
                 'type' => 'product',
                 'found_in' => 'products',
                 'table' => 'products'
             ];
         }

         // إذا لم نجد في المنتجات، نبحث في الباقات
         $package = Package::find($itemId);
         if ($package) {
             return [
                 'item' => $package,
                 'type' => 'package', 
                 'found_in' => 'packages',
                 'table' => 'packages'
             ];
         }

         // لم نجد العنصر في أي مكان
         return null;
     }

     /**
      * تحميل البيانات الكاملة للعنصر مع جميع العلاقات والتفاصيل
      */
     private function loadFullItemData(array $itemData): array
     {
         $item = $itemData['item'];
         $type = $itemData['type'];
         
         if ($type === 'product') {
             // تحميل المنتج مع جميع العلاقات
             $fullItem = Product::with([
                 'category', 
                 'images', 
                 'reviews',
                 'tags'
             ])->find($item->id);

             // جلب الخصومات الموجودة على هذا المنتج
             $existingDiscounts = Discount::where('product_id', $item->id)
                 ->where('is_active', true)
                 ->get();

             $details = [
                 'category' => $fullItem->category->name ?? 'غير محدد',
                 'sku' => $fullItem->sku ?? null,
                 'weight' => $fullItem->weight ?? null,
                 'dimensions' => $fullItem->dimensions ?? null,
                 'stock_quantity' => $fullItem->stock_quantity ?? null,
                 'images_count' => $fullItem->images->count() ?? 0,
                 'reviews_count' => $fullItem->reviews->count() ?? 0,
                 'average_rating' => $fullItem->reviews->avg('rating') ?? 0,
                 'tags' => $fullItem->tags->pluck('name')->toArray() ?? []
             ];

             $pricingInfo = [
                 'base_price' => $fullItem->price,
                 'sale_price' => $fullItem->sale_price ?? null,
                 'currency' => $fullItem->currency ?? 'SAR',
                 'tax_included' => $fullItem->tax_included ?? true,
                 'has_variations' => $fullItem->has_variations ?? false
             ];

         } else { // package
             // تحميل الباقة مع جميع العلاقات
             $fullItem = Package::with([
                 'products',
                 'category',
                 'reviews'
             ])->find($item->id);

             // جلب الخصومات الموجودة على هذه الباقة
             $existingDiscounts = Discount::where('package_id', $item->id)
                 ->where('is_active', true)
                 ->get();

             $details = [
                 'category' => $fullItem->category->name ?? 'غير محدد',
                 'duration' => $fullItem->duration ?? null,
                 'duration_type' => $fullItem->duration_type ?? null,
                 'products_count' => $fullItem->products->count() ?? 0,
                 'reviews_count' => $fullItem->reviews->count() ?? 0,
                 'average_rating' => $fullItem->reviews->avg('rating') ?? 0,
                 'included_products' => $fullItem->products->map(function($product) {
                     return [
                         'id' => $product->id,
                         'name' => $product->name,
                         'price' => $product->price
                     ];
                 })->toArray()
             ];

             $pricingInfo = [
                 'base_price' => $fullItem->price,
                 'sale_price' => $fullItem->sale_price ?? null,
                 'currency' => $fullItem->currency ?? 'SAR',
                 'individual_products_total' => $fullItem->products->sum('price') ?? 0,
                 'savings_amount' => ($fullItem->products->sum('price') - $fullItem->price) ?? 0,
                 'is_renewable' => $fullItem->is_renewable ?? false
             ];
         }

                   return [
              'item' => $fullItem,
              'details' => $details,
              'existing_discounts' => $existingDiscounts->map(function($discount) {
                  return [
                      'id' => $discount->id,
                      'name' => $discount->name,
                      'discount_type' => $discount->discount_type,
                      'discount_value' => $discount->discount_value,
                      'status' => $discount->status,
                      'timing_type' => $discount->timing_type,
                      'start_at' => $discount->start_at,
                      'end_at' => $discount->end_at
                  ];
              }),
              'pricing_info' => $pricingInfo
          ];
      }

     /**
      * تحسين بيانات الخصم لتشمل تفاصيل العنصر المرتبط
      */
     private function enhanceDiscountWithItemData($discount): array
     {
         $discountArray = $discount->toArray();
         
         // إضافة بيانات العنصر المرتبط
         if ($discount->item_type === 'product' && $discount->product) {
             // تحميل المنتج مع العلاقات المتاحة
             $product = Product::with([
                 'category', 
                 'reviews'
             ])->find($discount->product_id);
             
             if ($product) {
                 $discountArray['item_data'] = [
                     'id' => $product->id,
                     'name' => $product->name,
                     'description' => $product->description,
                     'sku' => $product->sku ?? null,
                     'weight' => $product->weight ?? null,
                     'selling_price' => $product->selling_price ?? null,
                     'purchase_cost' => $product->purchase_cost ?? null,
                     'is_available' => $product->is_available ?? true,
                     'category' => $product->category ? [
                         'id' => $product->category->id,
                         'name' => $product->category->name
                     ] : null,
                     'images' => [
                         'main_image' => $product->main_image_url,
                         'secondary_images' => $product->secondary_image_urls,
                         'has_main_image' => $product->hasMainImage(),
                         'has_secondary_images' => $product->hasSecondaryImages()
                     ],
                     'prices' => $product->prices ?? [],
                     'details' => [
                         'weight' => $product->weight ?? null,
                         'total_warehouse_quantity' => $product->total_warehouse_quantity ?? 0,
                         'profit_margin' => $product->formatted_profit_margin ?? '0%',
                         'profit_amount' => $product->profit_amount ?? 0,
                         'reviews_count' => $product->reviews->count(),
                         'average_rating' => $product->reviews->avg('rating') ?? 0
                     ]
                 ];
             }
             
         } elseif ($discount->item_type === 'package' && $discount->package) {
             // تحميل الباقة مع العلاقات المتاحة
             $package = Package::with([
                 'products',
                 'category',
                 'reviews'
             ])->find($discount->package_id);
             
             if ($package) {
                 $discountArray['item_data'] = [
                     'id' => $package->id,
                     'name' => $package->name,
                     'description' => $package->description,
                     'total_price' => $package->total_price ?? null,
                     'is_active' => $package->is_active ?? true,
                     'category' => $package->category ? [
                         'id' => $package->category->id,
                         'name' => $package->category->name
                     ] : null,
                     'images' => [
                         'main_image' => $package->main_image_url,
                         'secondary_images' => $package->secondary_image_urls
                     ],
                     'products' => $package->products->map(function($product) {
                         return [
                             'id' => $product->id,
                             'name' => $product->name,
                             'selling_price' => $product->selling_price ?? null,
                             'main_image' => $product->main_image_url ?? null,
                             'quantity' => $product->pivot->quantity ?? 1
                         ];
                     }),
                     'prices' => $package->prices ?? [],
                     'details' => [
                         'products_count' => $package->products->count(),
                         'calculated_price' => $package->calculated_price ?? 0,
                         'individual_products_total' => $package->products->sum('selling_price'),
                         'reviews_count' => $package->reviews->count(),
                         'average_rating' => $package->reviews->avg('rating') ?? 0
                     ]
                 ];
             }
         }

         // إضافة country_discounts: قائمة بكل الدول وقيم الخصم الخاصة بها
         $discountArray['country_discounts'] = $discount->countryValues->map(function($cv) {
            return [
                'country_code' => $cv->country_code,
                'discount_type' => $cv->discount_type,
                'discount_value' => $cv->discount_value
            ];
        })->values();

         // إضافة معلومات إضافية مفيدة
         $discountArray['calculated_info'] = [
             'usage_percentage' => $discount->available_quantity 
                 ? ($discount->used_quantity / $discount->available_quantity) * 100 
                 : 0,
             'remaining_quantity' => $discount->available_quantity 
                 ? $discount->available_quantity - $discount->used_quantity 
                 : null,
             'is_unlimited' => $discount->available_quantity === null,
             'has_time_limit' => $discount->timing_type === 'scheduled'
         ];

         return $discountArray;
     }
} 