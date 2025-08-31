<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class WishlistController extends Controller
{
    /**
     * عرض قائمة المفضلة للعميل
     */
    public function index(Request $request): JsonResponse
    {
        $clientId = $request->user()->id;
        $wishlist = Wishlist::getClientWishlist($clientId);

        return response()->json([
            'success' => true,
            'message' => 'تم جلب قائمة المفضلة بنجاح',
            'data' => $wishlist,
            'count' => $wishlist->count()
        ]);
    }

    /**
     * إضافة منتج للمفضلة
     */
    public function add(Request $request): JsonResponse
    {
        $request->validate([
            'product_id' => 'required|exists:products,id'
        ]);

        $clientId = $request->user()->id;
        $productId = $request->product_id;

        // التحقق من عدم وجود المنتج مسبقاً
        if (Wishlist::isInWishlist($clientId, $productId)) {
            return response()->json([
                'success' => false,
                'message' => 'المنتج موجود بالفعل في المفضلة'
            ], 409);
        }

        Wishlist::addToWishlist($clientId, $productId);

        return response()->json([
            'success' => true,
            'message' => 'تم إضافة المنتج للمفضلة بنجاح'
        ], 201);
    }

    /**
     * حذف منتج من المفضلة
     */
    public function remove(Request $request): JsonResponse
    {
        $request->validate([
            'product_id' => 'required|exists:products,id'
        ]);

        $clientId = $request->user()->id;
        $productId = $request->product_id;

        $removed = Wishlist::removeFromWishlist($clientId, $productId);

        return response()->json([
            'success' => $removed,
            'message' => $removed ? 'تم حذف المنتج من المفضلة' : 'المنتج غير موجود في المفضلة'
        ], $removed ? 200 : 404);
    }

    /**
     * التحقق من وجود منتج في المفضلة
     */
    public function check(Request $request): JsonResponse
    {
        $request->validate([
            'product_id' => 'required|exists:products,id'
        ]);

        $clientId = $request->user()->id;
        $productId = $request->product_id;

        $exists = Wishlist::isInWishlist($clientId, $productId);

        return response()->json([
            'success' => true,
            'in_wishlist' => $exists,
            'message' => $exists ? 'المنتج موجود في المفضلة' : 'المنتج غير موجود في المفضلة'
        ]);
    }

    /**
     * عداد المنتجات في المفضلة
     */
    public function count(Request $request): JsonResponse
    {
        $clientId = $request->user()->id;
        $count = Wishlist::getWishlistCount($clientId);

        return response()->json([
            'success' => true,
            'count' => $count,
            'message' => "عدد المنتجات في المفضلة: {$count}"
        ]);
    }
}
