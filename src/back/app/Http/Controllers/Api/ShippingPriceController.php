<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ShippingPrice;

class ShippingPriceController extends Controller
{
    // عرض كل الأسعار
    public function index()
    {
        $prices = ShippingPrice::all();
        return response()->json([
            'success' => true,
            'data' => $prices
        ]);
    }

    // تعديل سعر دولة
    public function update(Request $request, $country_code)
    {
        $request->validate([
            'shipping_price' => 'required|numeric|min:0'
        ]);
        $price = ShippingPrice::where('country_code', $country_code)->first();
        if (!$price) {
            return response()->json([
                'success' => false,
                'message' => 'الدولة غير موجودة'
            ], 404);
        }
        $price->shipping_price = $request->shipping_price;
        $price->save();
        return response()->json([
            'success' => true,
            'data' => $price
        ]);
    }
}
