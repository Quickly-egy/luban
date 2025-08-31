<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class CouponController extends Controller
{
    /**
     * عرض جميع الكوبونات
     */
    public function index(Request $request): JsonResponse
    {
        $query = Coupon::with(['product', 'usages.client']);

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

        // تصفية حسب النطاق
        if ($request->has('scope')) {
            $query->where('scope', $request->scope);
        }

        // تصفية حسب المنتج
        if ($request->has('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        // تصفية حسب نوع الخصم
        if ($request->has('discount_type')) {
            $query->where('discount_type', $request->discount_type);
        }

        // البحث بالكود
        if ($request->has('code')) {
            $query->byCode($request->code);
        }

        // ترتيب النتائج
        $sortBy = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        $query->orderBy($sortBy, $sortDirection);

        // ترقيم النتائج
        $perPage = min($request->get('per_page', 15), 50);
        $coupons = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'تم جلب الكوبونات بنجاح',
            'data' => [
                'coupons' => $coupons->items(),
                'pagination' => [
                    'current_page' => $coupons->currentPage(),
                    'last_page' => $coupons->lastPage(),
                    'per_page' => $coupons->perPage(),
                    'total' => $coupons->total(),
                ]
            ]
        ]);
    }

    /**
     * إنشاء كوبون جديد
     */
    public function store(Request $request): JsonResponse
    {
        $validatedData = $request->validate([
            'code' => 'nullable|string|max:20|unique:coupons,code',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'scope' => ['required', Rule::in(['all_products', 'specific_product'])],
            'product_id' => 'nullable|exists:products,id',
            'discount_type' => ['required', Rule::in(['percentage', 'fixed'])],
            'discount_value' => 'required|numeric|min:0',
            'minimum_order_amount' => 'nullable|numeric|min:0',
            'maximum_discount_amount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'usage_limit_per_client' => 'nullable|integer|min:1',
            'starts_at' => 'nullable|date|after:now',
            'expires_at' => 'nullable|date|after:starts_at'
        ]);

        // التحقق من المنتج المحدد للكوبونات ذات النطاق المحدد
        if ($validatedData['scope'] === 'specific_product' && !$request->has('product_id')) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات غير صحيحة',
                'errors' => ['product_id' => 'يجب تحديد المنتج للكوبونات ذات النطاق المحدد']
            ], 422);
        }

        // إزالة product_id إذا كان النطاق لكل المنتجات
        if ($validatedData['scope'] === 'all_products') {
            $validatedData['product_id'] = null;
        }

        // التحقق من نوع الخصم
        if ($validatedData['discount_type'] === 'percentage' && $validatedData['discount_value'] > 100) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات غير صحيحة',
                'errors' => ['discount_value' => 'نسبة الخصم لا يمكن أن تتجاوز 100%']
            ], 422);
        }

        $coupon = Coupon::create($validatedData);

        return response()->json([
            'success' => true,
            'message' => 'تم إنشاء الكوبون بنجاح',
            'data' => [
                'coupon' => $coupon->load(['product', 'usages'])
            ]
        ], 201);
    }

    /**
     * عرض كوبون محدد
     */
    public function show(Coupon $coupon): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'تم جلب بيانات الكوبون بنجاح',
            'data' => [
                'coupon' => $coupon->load(['product', 'usages.client', 'usages.order'])
            ]
        ]);
    }

    /**
     * تحديث كوبون موجود
     */
    public function update(Request $request, Coupon $coupon): JsonResponse
    {
        $validatedData = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'scope' => ['sometimes', Rule::in(['all_products', 'specific_product'])],
            'product_id' => 'nullable|exists:products,id',
            'discount_type' => ['sometimes', Rule::in(['percentage', 'fixed'])],
            'discount_value' => 'sometimes|numeric|min:0',
            'minimum_order_amount' => 'nullable|numeric|min:0',
            'maximum_discount_amount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'usage_limit_per_client' => 'nullable|integer|min:1',
            'starts_at' => 'nullable|date|after:now',
            'expires_at' => 'nullable|date|after:starts_at'
        ]);

        // التحقق من نوع الخصم
        if (isset($validatedData['discount_type']) && $validatedData['discount_type'] === 'percentage') {
            $discountValue = $validatedData['discount_value'] ?? $coupon->discount_value;
            if ($discountValue > 100) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => ['discount_value' => 'نسبة الخصم لا يمكن أن تتجاوز 100%']
                ], 422);
            }
        }

        // إزالة product_id إذا كان النطاق لكل المنتجات
        if (isset($validatedData['scope']) && $validatedData['scope'] === 'all_products') {
            $validatedData['product_id'] = null;
        }

        $coupon->update($validatedData);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث الكوبون بنجاح',
            'data' => [
                'coupon' => $coupon->fresh()->load(['product', 'usages'])
            ]
        ]);
    }

    /**
     * حذف كوبون
     */
    public function destroy(Coupon $coupon): JsonResponse
    {
        $coupon->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم حذف الكوبون بنجاح'
        ]);
    }

    /**
     * تفعيل كوبون
     */
    public function activate(Coupon $coupon): JsonResponse
    {
        $coupon->activate();

        return response()->json([
            'success' => true,
            'message' => 'تم تفعيل الكوبون بنجاح',
            'data' => [
                'coupon' => $coupon->fresh()
            ]
        ]);
    }

    /**
     * إيقاف كوبون
     */
    public function deactivate(Coupon $coupon): JsonResponse
    {
        $coupon->deactivate();

        return response()->json([
            'success' => true,
            'message' => 'تم إيقاف الكوبون بنجاح',
            'data' => [
                'coupon' => $coupon->fresh()
            ]
        ]);
    }

    /**
     * تمديد صلاحية الكوبون
     */
    public function extendExpiration(Request $request, Coupon $coupon): JsonResponse
    {
        $request->validate([
            'expires_at' => 'required|date|after:now'
        ]);

        $coupon->extendExpiration(Carbon::parse($request->expires_at));

        return response()->json([
            'success' => true,
            'message' => 'تم تمديد صلاحية الكوبون بنجاح',
            'data' => [
                'coupon' => $coupon->fresh()
            ]
        ]);
    }

    /**
     * زيادة عدد مرات الاستخدام المسموح
     */
    public function increaseUsageLimit(Request $request, Coupon $coupon): JsonResponse
    {
        $request->validate([
            'additional_uses' => 'required|integer|min:1'
        ]);

        $coupon->increaseUsageLimit($request->additional_uses);

        return response()->json([
            'success' => true,
            'message' => 'تم زيادة عدد مرات الاستخدام بنجاح',
            'data' => [
                'coupon' => $coupon->fresh()
            ]
        ]);
    }

    /**
     * إعادة توليد كود الكوبون
     */
    public function regenerateCode(Coupon $coupon): JsonResponse
    {
        $newCode = $coupon->regenerateCode();

        return response()->json([
            'success' => true,
            'message' => 'تم إعادة توليد كود الكوبون بنجاح',
            'data' => [
                'coupon' => $coupon->fresh(),
                'new_code' => $newCode
            ]
        ]);
    }

    /**
     * التحقق من صلاحية كوبون
     */
    public function validateCoupon(Request $request): JsonResponse
    {
        $request->validate([
            'code' => 'required|string',
            'client_id' => 'required|exists:clients,id',
            'order_amount' => 'required|numeric|min:0',
            'product_id' => 'nullable|exists:products,id'
        ]);

        $coupon = Coupon::byCode($request->code)->first();

        if (!$coupon) {
            return response()->json([
                'success' => false,
                'message' => 'كود الكوبون غير صحيح'
            ], 404);
        }

        try {
            $validation = $coupon->canBeUsedBy($request->client_id, $request->order_amount);
            
            if ($validation['valid']) {
                $discountData = $coupon->calculateDiscount($request->order_amount, $request->product_id);
                
                return response()->json([
                    'success' => true,
                    'message' => $validation['message'],
                    'data' => [
                        'coupon' => $coupon,
                        'discount_calculation' => $discountData,
                        'can_use' => true
                    ]
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $validation['message'],
                    'data' => [
                        'coupon' => $coupon,
                        'can_use' => false
                    ]
                ], 422);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * إحصائيات استخدام الكوبون
     */
    public function statistics(Coupon $coupon): JsonResponse
    {
        $stats = [
            'coupon_info' => [
                'id' => $coupon->id,
                'code' => $coupon->code,
                'name' => $coupon->name,
                'scope' => $coupon->scope,
                'product' => $coupon->product ? $coupon->product->name : 'جميع المنتجات',
                'status' => $coupon->status,
                'discount_type' => $coupon->discount_type,
                'discount_value' => $coupon->discount_value
            ],
            'usage_stats' => $coupon->usage_stats,
            'clients_who_used' => $coupon->usages()
                ->with('client:id,first_name,last_name,email')
                ->get()
                ->map(function($usage) {
                    return [
                        'client' => $usage->client,
                        'order_amount' => $usage->order_amount,
                        'discount_amount' => $usage->discount_amount,
                        'final_amount' => $usage->final_amount,
                        'used_at' => $usage->created_at
                    ];
                }),
            'daily_usage' => $coupon->usages()
                ->selectRaw('DATE(created_at) as date, COUNT(*) as uses, SUM(discount_amount) as total_discount, AVG(order_amount) as avg_order')
                ->groupBy('date')
                ->orderBy('date', 'desc')
                ->limit(30)
                ->get()
        ];

        return response()->json([
            'success' => true,
            'message' => 'تم جلب إحصائيات الكوبون بنجاح',
            'data' => $stats
        ]);
    }

    /**
     * البحث عن كوبون بالكود
     */
    public function findByCode(Request $request): JsonResponse
    {
        $request->validate([
            'code' => 'required|string'
        ]);

        $coupon = Coupon::byCode($request->code)->first();

        if (!$coupon) {
            return response()->json([
                'success' => false,
                'message' => 'كود الكوبون غير موجود'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'تم العثور على الكوبون',
            'data' => [
                'coupon' => $coupon->load('product')
            ]
        ]);
    }

    /**
     * عرض الكوبونات الصالحة
     */
    public function getValidCoupons(): JsonResponse
    {
        $coupons = Coupon::validNow()->with('product')->get();

        return response()->json([
            'success' => true,
            'message' => 'تم جلب الكوبونات الصالحة بنجاح',
            'data' => [
                'valid_coupons' => $coupons
            ]
        ]);
    }
} 