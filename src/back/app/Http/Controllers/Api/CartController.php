<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CartController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $clientId = $request->user()->id;
        $cart = Cart::getClientCart($clientId);

        return response()->json([
            'success' => true,
            'message' => 'تم جلب محتويات السلة بنجاح',
            'data' => $cart
        ]);
    }

    public function add(Request $request): JsonResponse
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1|max:99'
        ]);

        $clientId = $request->user()->id;
        $cartItem = Cart::addToCart($clientId, $request->product_id, $request->quantity);

        return response()->json([
            'success' => true,
            'message' => 'تم إضافة المنتج للسلة بنجاح',
            'data' => $cartItem
        ], 201);
    }

    public function updateQuantity(Request $request): JsonResponse
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1|max:99'
        ]);

        $clientId = $request->user()->id;
        $cartItem = Cart::updateQuantity($clientId, $request->product_id, $request->quantity);

        if ($cartItem) {
            return response()->json([
                'success' => true,
                'message' => 'تم تحديث الكمية بنجاح',
                'data' => $cartItem
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'المنتج غير موجود في السلة'
        ], 404);
    }

    public function remove(Request $request): JsonResponse
    {
        $request->validate([
            'product_id' => 'required|exists:products,id'
        ]);

        $clientId = $request->user()->id;
        $removed = Cart::removeFromCart($clientId, $request->product_id);

        return response()->json([
            'success' => $removed,
            'message' => $removed ? 'تم حذف المنتج من السلة' : 'المنتج غير موجود في السلة'
        ], $removed ? 200 : 404);
    }

    public function clear(Request $request): JsonResponse
    {
        $clientId = $request->user()->id;
        $cleared = Cart::clearCart($clientId);

        return response()->json([
            'success' => $cleared,
            'message' => $cleared ? 'تم مسح السلة بنجاح' : 'السلة فارغة بالفعل'
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        $clientId = $request->user()->id;
        $summary = Cart::getCartSummary($clientId);

        return response()->json([
            'success' => true,
            'message' => 'ملخص السلة',
            'data' => $summary
        ]);
    }
}
