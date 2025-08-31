<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\FreeShippingThreshold;

class FreeShippingThresholdController extends Controller
{
    // عرض كل الحدود
    public function index()
    {
        $thresholds = FreeShippingThreshold::all();
        return response()->json([
            'success' => true,
            'data' => $thresholds
        ]);
    }

    // تعديل حد دولة
    public function update(Request $request, $country_code)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0'
        ]);
        $threshold = FreeShippingThreshold::where('country_code', $country_code)->first();
        if (!$threshold) {
            return response()->json([
                'success' => false,
                'message' => 'الدولة غير موجودة'
            ], 404);
        }
        $threshold->amount = $request->amount;
        $threshold->save();
        return response()->json([
            'success' => true,
            'data' => $threshold
        ]);
    }
}
