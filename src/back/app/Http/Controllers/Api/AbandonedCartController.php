<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AbandonedCart;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class AbandonedCartController extends Controller
{
    /**
     * حفظ السلة المتروكة
     * API لحفظ بيانات السلة عندما يتركها العميل دون شراء
     */
    public function saveAbandonedCart(Request $request): JsonResponse
    {
        try {
            // التحقق من صحة البيانات
            $validator = Validator::make($request->all(), [
                'client_id' => 'required|exists:clients,id',
                'cart_data' => 'nullable|array', // يمكن أن يكون null أو فارغ
                'cart_data.*.product_id' => 'required_if:cart_data,!=,null|integer',
                'cart_data.*.product_name' => 'required_if:cart_data,!=,null|string',
                'cart_data.*.quantity' => 'required_if:cart_data,!=,null|integer|min:1',
                'cart_data.*.unit_price' => 'required_if:cart_data,!=,null|numeric|min:0',
                'session_id' => 'nullable|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            $clientId = $request->client_id;
            $cartData = $request->cart_data ?? []; // إذا لم يتم إرسال cart_data، استخدم مصفوفة فارغة
            $sessionId = $request->session_id;

            // التحقق من وجود العميل
            $client = Client::find($clientId);
            if (!$client) {
                return response()->json([
                    'success' => false,
                    'message' => 'العميل غير موجود'
                ], 404);
            }

            // حفظ أو تحديث السلة المتروكة
            $abandonedCart = AbandonedCart::saveAbandonedCart($clientId, $cartData, $sessionId);

            return response()->json([
                'success' => true,
                'message' => 'تم حفظ السلة المتروكة بنجاح',
                'data' => [
                    'abandoned_cart_id' => $abandonedCart->id,
                    'client_id' => $abandonedCart->client_id,
                    'total_amount' => $abandonedCart->total_amount,
                    'items_count' => $abandonedCart->items_count,
                    'abandoned_at' => $abandonedCart->abandoned_at->format('Y-m-d H:i:s'),
                    'cart_data' => $abandonedCart->cart_data
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء حفظ السلة المتروكة',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * عرض جميع السلات المتروكة مع بيانات العملاء
     */
    public function getAbandonedCarts(Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 15);
            $sortBy = $request->get('sort_by', 'abandoned_at');
            $sortOrder = $request->get('sort_order', 'desc');
            
            // فلترة حسب التاريخ إذا تم تمريرها
            $startDate = $request->get('start_date');
            $endDate = $request->get('end_date');

            $query = AbandonedCart::with('client:id,first_name,last_name,email,phone');

            // تطبيق فلترة التاريخ
            if ($startDate && $endDate) {
                $query->inDateRange($startDate, $endDate);
            }

            // ترتيب النتائج
            $query->orderBy($sortBy, $sortOrder);

            $abandonedCarts = $query->paginate($perPage);

            // تنسيق البيانات
            $formattedCarts = $abandonedCarts->getCollection()->map(function ($cart) {
                return [
                    'id' => $cart->id,
                    'client' => [
                        'id' => $cart->client->id,
                        'name' => trim($cart->client->first_name . ' ' . $cart->client->last_name),
                        'first_name' => $cart->client->first_name,
                        'last_name' => $cart->client->last_name,
                        'email' => $cart->client->email,
                        'phone' => $cart->client->phone
                    ],
                    'cart_data' => $cart->cart_data,
                    'total_amount' => $cart->total_amount,
                    'items_count' => $cart->items_count,
                    'session_id' => $cart->session_id,
                    'abandoned_at' => $cart->abandoned_at->format('Y-m-d H:i:s'),
                    'days_since_abandoned' => $cart->abandoned_at->diffInDays(now())
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'تم جلب السلات المتروكة بنجاح',
                'data' => $formattedCarts,
                'pagination' => [
                    'current_page' => $abandonedCarts->currentPage(),
                    'last_page' => $abandonedCarts->lastPage(),
                    'per_page' => $abandonedCarts->perPage(),
                    'total' => $abandonedCarts->total()
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب السلات المتروكة',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * عرض إحصائيات السلات المتروكة والمنتجات الأكثر تركاً
     */
    public function getAbandonedCartsStatistics(Request $request): JsonResponse
    {
        try {
            // الحصول على الإحصائيات العامة
            $generalStats = AbandonedCart::getStatistics();
            
            // إحصائيات إضافية
            $recentCarts = AbandonedCart::recent(7)->count(); // آخر 7 أيام
            $thisMonthCarts = AbandonedCart::recent(30)->count(); // آخر 30 يوم
            
            // أكثر المنتجات تركاً (مفصل أكثر)
            $topAbandonedProducts = AbandonedCart::getMostAbandonedProducts(10);
            
            // إحصائيات حسب الوقت
            $hourlyStats = $this->getHourlyAbandonmentStats();
            $dailyStats = $this->getDailyAbandonmentStats();

            return response()->json([
                'success' => true,
                'message' => 'تم جلب إحصائيات السلات المتروكة بنجاح',
                'data' => [
                    'general_statistics' => $generalStats,
                    'time_based_stats' => [
                        'last_7_days' => $recentCarts,
                        'last_30_days' => $thisMonthCarts,
                        'hourly_distribution' => $hourlyStats,
                        'daily_distribution' => $dailyStats
                    ],
                    'top_abandoned_products' => $topAbandonedProducts
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب الإحصائيات',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * حذف سلة متروكة محددة
     */
    public function deleteAbandonedCart($id): JsonResponse
    {
        try {
            $abandonedCart = AbandonedCart::find($id);
            
            if (!$abandonedCart) {
                return response()->json([
                    'success' => false,
                    'message' => 'السلة المتروكة غير موجودة'
                ], 404);
            }

            $abandonedCart->delete();

            return response()->json([
                'success' => true,
                'message' => 'تم حذف السلة المتروكة بنجاح'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف السلة المتروكة',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * إحصائيات الترك حسب الساعة
     */
    private function getHourlyAbandonmentStats()
    {
        $hourlyStats = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $count = AbandonedCart::whereRaw('HOUR(abandoned_at) = ?', [$hour])->count();
            $hourlyStats[] = [
                'hour' => $hour,
                'count' => $count
            ];
        }
        return $hourlyStats;
    }

    /**
     * إحصائيات الترك حسب اليوم (آخر 7 أيام)
     */
    private function getDailyAbandonmentStats()
    {
        $dailyStats = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $count = AbandonedCart::whereDate('abandoned_at', $date)->count();
            $dailyStats[] = [
                'date' => $date,
                'count' => $count
            ];
        }
        return $dailyStats;
    }
}
