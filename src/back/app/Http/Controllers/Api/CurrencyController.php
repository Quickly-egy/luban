<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CurrencyController extends Controller
{
    public function index(): JsonResponse
    {
        $currencies = Currency::orderBy('name')->get();
        
        return response()->json([
            'success' => true,
            'message' => 'تم جلب العملات بنجاح',
            'data' => $currencies
        ]);
    }

    public function active(): JsonResponse
    {
        $currencies = Currency::getActiveCurrencies();
        
        return response()->json([
            'success' => true,
            'message' => 'تم جلب العملات النشطة بنجاح',
            'data' => $currencies
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|size:3|unique:currencies',
            'symbol' => 'required|string|max:10',
            'exchange_rate' => 'required|numeric|min:0.0001'
        ]);

        $currency = Currency::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'تم إنشاء العملة بنجاح',
            'data' => $currency
        ], 201);
    }

    public function update(Request $request, Currency $currency): JsonResponse
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'code' => 'sometimes|string|size:3|unique:currencies,code,' . $currency->id,
            'symbol' => 'sometimes|string|max:10',
            'exchange_rate' => 'sometimes|numeric|min:0.0001'
        ]);

        $currency->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث العملة بنجاح',
            'data' => $currency
        ]);
    }

    public function destroy(Currency $currency): JsonResponse
    {
        try {
            $currency->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'تم حذف العملة بنجاح'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function setDefault(Currency $currency): JsonResponse
    {
        $currency->setAsDefault();

        return response()->json([
            'success' => true,
            'message' => 'تم تعيين العملة كافتراضية بنجاح'
        ]);
    }

    public function toggleStatus(Currency $currency): JsonResponse
    {
        $newStatus = !$currency->is_active;
        $currency->update(['is_active' => $newStatus]);

        $message = $newStatus ? 'تم تفعيل العملة بنجاح' : 'تم إلغاء تفعيل العملة بنجاح';

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $currency
        ]);
    }

    public function convert(Request $request): JsonResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:0',
            'from_currency' => 'required|string|size:3',
            'to_currency' => 'required|string|size:3'
        ]);

        try {
            $convertedAmount = Currency::convertBetweenCurrencies(
                $request->amount,
                $request->from_currency,
                $request->to_currency
            );

            return response()->json([
                'success' => true,
                'message' => 'تم تحويل العملة بنجاح',
                'data' => [
                    'original_amount' => $request->amount,
                    'from_currency' => $request->from_currency,
                    'to_currency' => $request->to_currency,
                    'converted_amount' => round($convertedAmount, 2),
                    'exchange_info' => "تحويل {$request->amount} {$request->from_currency} = " . round($convertedAmount, 2) . " {$request->to_currency}"
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
}
