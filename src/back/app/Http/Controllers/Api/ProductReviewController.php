<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class ProductReviewController extends Controller
{
    /**
     * جلب تقييمات منتج معين (عام - للمستخدمين)
     */
    public function getProductReviews($productId): JsonResponse
    {
        try {
            $product = Product::findOrFail($productId);
            
            $reviews = ProductReview::with(['customer'])
                ->forProduct($productId)
                ->active()
                ->orderByDesc('is_admin_review') // تقييمات الإدارة أولاً
                ->orderByDesc('created_at')
                ->get();

            $reviewsData = $reviews->map(function ($review) {
                return [
                    'id' => $review->id,
                    'customer_name' => $review->reviewer_name,
                    'comment' => $review->comment,
                    'rating' => $review->rating,
                    'stars' => $review->stars,
                    'is_admin_review' => $review->is_admin_review,
                    'created_at' => $review->created_at->format('Y-m-d H:i'),
                    'formatted_date' => $review->created_at->diffForHumans(),
                ];
            });

            // إحصائيات التقييمات
            $stats = [
                'total_reviews' => $reviews->count(),
                'average_rating' => $reviews->count() > 0 ? round($reviews->avg('rating'), 1) : 0,
                'rating_distribution' => [
                    '5_stars' => $reviews->where('rating', 5)->count(),
                    '4_stars' => $reviews->where('rating', 4)->count(),
                    '3_stars' => $reviews->where('rating', 3)->count(),
                    '2_stars' => $reviews->where('rating', 2)->count(),
                    '1_star' => $reviews->where('rating', 1)->count(),
                ]
            ];

            return response()->json([
                'status' => 'success',
                'message' => 'تم جلب تقييمات المنتج بنجاح',
                'data' => [
                    'product' => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'main_image_url' => $product->main_image_url,
                    ],
                    'reviews' => $reviewsData,
                    'statistics' => $stats
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في جلب التقييمات: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * جلب جميع التقييمات (للإدارة فقط)
     */
    public function getAllReviews(Request $request): JsonResponse
    {
        try {
            $query = ProductReview::with(['product', 'customer']);

            // فلترة حسب حالة التفعيل
            if ($request->has('is_active')) {
                $query->where('is_active', $request->boolean('is_active'));
            }

            // فلترة حسب نوع التقييم
            if ($request->has('is_admin_review')) {
                $query->where('is_admin_review', $request->boolean('is_admin_review'));
            }

            // فلترة حسب المنتج
            if ($request->filled('product_id')) {
                $query->forProduct($request->product_id);
            }

            // فلترة حسب التقييم
            if ($request->filled('rating')) {
                $query->where('rating', $request->rating);
            }

            // البحث في التعليقات
            if ($request->filled('search')) {
                $query->where('comment', 'like', '%' . $request->search . '%');
            }

            $reviews = $query->orderByDesc('created_at')
                           ->paginate($request->input('per_page', 15));

            $reviewsData = $reviews->getCollection()->map(function ($review) {
                return [
                    'id' => $review->id,
                    'product' => [
                        'id' => $review->product->id,
                        'name' => $review->product->name,
                        'main_image_url' => $review->product->main_image_url,
                    ],
                    'customer_name' => $review->reviewer_name,
                    'customer_id' => $review->customer_id,
                    'comment' => $review->comment,
                    'rating' => $review->rating,
                    'stars' => $review->stars,
                    'is_active' => $review->is_active,
                    'is_admin_review' => $review->is_admin_review,
                    'created_at' => $review->created_at->format('Y-m-d H:i'),
                    'updated_at' => $review->updated_at->format('Y-m-d H:i'),
                ];
            });

            return response()->json([
                'status' => 'success',
                'message' => 'تم جلب جميع التقييمات بنجاح',
                'data' => $reviewsData,
                'pagination' => [
                    'current_page' => $reviews->currentPage(),
                    'per_page' => $reviews->perPage(),
                    'total' => $reviews->total(),
                    'last_page' => $reviews->lastPage(),
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في جلب التقييمات: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * إضافة تقييم للمنتج (للعملاء)
     */
    public function addReview(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'product_id' => 'required|exists:products,id',
                'customer_id' => 'required|exists:clients,id',
                'comment' => 'required|string|max:1000',
                'rating' => 'required|integer|min:1|max:5',
            ]);

            // التحقق من عدم وجود تقييم سابق للعميل نفسه على المنتج نفسه
            $existingReview = ProductReview::where('product_id', $request->product_id)
                                         ->where('customer_id', $request->customer_id)
                                         ->first();

            if ($existingReview) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'لقد قمت بتقييم هذا المنتج من قبل. يمكنك تعديل تقييمك الحالي.',
                    'existing_review_id' => $existingReview->id
                ], 422);
            }

            $review = ProductReview::create([
                'product_id' => $request->product_id,
                'customer_id' => $request->customer_id,
                'comment' => $request->comment,
                'rating' => $request->rating,
                'is_active' => false, // غير مفعل حتى موافقة الإدارة
                'is_admin_review' => false,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'تم إضافة التقييم بنجاح. سيظهر بعد موافقة الإدارة.',
                'data' => [
                    'id' => $review->id,
                    'product_id' => $review->product_id,
                    'customer_id' => $review->customer_id,
                    'comment' => $review->comment,
                    'rating' => $review->rating,
                    'stars' => $review->stars,
                    'is_active' => $review->is_active,
                    'created_at' => $review->created_at->format('Y-m-d H:i'),
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في إضافة التقييم: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * إضافة تقييم من الإدارة
     */
    public function addAdminReview(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'product_id' => 'required|exists:products,id',
                'comment' => 'required|string|max:1000',
                'rating' => 'required|integer|min:1|max:5',
            ]);

            $review = ProductReview::create([
                'product_id' => $request->product_id,
                'customer_id' => null, // الإدارة لا تحتاج customer_id
                'comment' => $request->comment,
                'rating' => $request->rating,
                'is_active' => true, // مفعل تلقائياً
                'is_admin_review' => true,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'تم إضافة تقييم الإدارة بنجاح',
                'data' => [
                    'id' => $review->id,
                    'product_id' => $review->product_id,
                    'reviewer_name' => $review->reviewer_name,
                    'comment' => $review->comment,
                    'rating' => $review->rating,
                    'stars' => $review->stars,
                    'is_active' => $review->is_active,
                    'is_admin_review' => $review->is_admin_review,
                    'created_at' => $review->created_at->format('Y-m-d H:i'),
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في إضافة تقييم الإدارة: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * تعديل تقييم
     */
    public function updateReview(Request $request, $id): JsonResponse
    {
        try {
            $review = ProductReview::findOrFail($id);

            $request->validate([
                'comment' => 'sometimes|required|string|max:1000',
                'rating' => 'sometimes|required|integer|min:1|max:5',
            ]);

            $review->update($request->only(['comment', 'rating']));

            return response()->json([
                'status' => 'success',
                'message' => 'تم تحديث التقييم بنجاح',
                'data' => [
                    'id' => $review->id,
                    'comment' => $review->comment,
                    'rating' => $review->rating,
                    'stars' => $review->stars,
                    'updated_at' => $review->updated_at->format('Y-m-d H:i'),
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في تحديث التقييم: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * تفعيل/إلغاء تفعيل التقييم
     */
    public function toggleReviewStatus($id): JsonResponse
    {
        try {
            $review = ProductReview::findOrFail($id);
            
            $review->update([
                'is_active' => !$review->is_active
            ]);

            $message = $review->is_active ? 'تم تفعيل التقييم بنجاح' : 'تم إلغاء تفعيل التقييم بنجاح';

            return response()->json([
                'status' => 'success',
                'message' => $message,
                'data' => [
                    'id' => $review->id,
                    'is_active' => $review->is_active,
                    'updated_at' => $review->updated_at->format('Y-m-d H:i'),
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في تغيير حالة التقييم: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * حذف تقييم
     */
    public function deleteReview($id): JsonResponse
    {
        try {
            $review = ProductReview::findOrFail($id);
            $review->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'تم حذف التقييم بنجاح',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في حذف التقييم: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * جلب تقييم واحد
     */
    public function getReview($id): JsonResponse
    {
        try {
            $review = ProductReview::with(['product', 'customer'])->findOrFail($id);

            return response()->json([
                'status' => 'success',
                'message' => 'تم جلب التقييم بنجاح',
                'data' => [
                    'id' => $review->id,
                    'product' => [
                        'id' => $review->product->id,
                        'name' => $review->product->name,
                        'main_image_url' => $review->product->main_image_url,
                    ],
                    'customer_name' => $review->reviewer_name,
                    'customer_id' => $review->customer_id,
                    'comment' => $review->comment,
                    'rating' => $review->rating,
                    'stars' => $review->stars,
                    'is_active' => $review->is_active,
                    'is_admin_review' => $review->is_admin_review,
                    'created_at' => $review->created_at->format('Y-m-d H:i'),
                    'updated_at' => $review->updated_at->format('Y-m-d H:i'),
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في جلب التقييم: ' . $e->getMessage(),
            ], 500);
        }
    }
}
