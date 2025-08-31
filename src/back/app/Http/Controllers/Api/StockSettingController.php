<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockSetting;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class StockSettingController extends Controller
{
    /**
     * Get the current stock setting
     */
    public function index(): JsonResponse
    {
        $setting = StockSetting::first();
        
        if (!$setting) {
            // Create default setting if none exists
            $setting = StockSetting::create([
                'low_stock_threshold' => 10,
                'is_active' => true
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $setting
        ]);
    }

    /**
     * Update or create stock setting
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'low_stock_threshold' => 'required|integer|min:0',
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        // Get or create the setting (should only be one record)
        $setting = StockSetting::first();
        
        if ($setting) {
            // Update existing setting
            $setting->update([
                'low_stock_threshold' => $request->low_stock_threshold,
                'is_active' => $request->boolean('is_active', $setting->is_active)
            ]);
        } else {
            // Create new setting
            $setting = StockSetting::create([
                'low_stock_threshold' => $request->low_stock_threshold,
                'is_active' => $request->boolean('is_active', true)
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Stock setting updated successfully',
            'data' => $setting
        ]);
    }

    /**
     * Update low stock threshold only
     */
    public function updateThreshold(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'low_stock_threshold' => 'required|integer|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $setting = StockSetting::first();
        
        if (!$setting) {
            $setting = StockSetting::create([
                'low_stock_threshold' => $request->low_stock_threshold,
                'is_active' => true
            ]);
        } else {
            $setting->update([
                'low_stock_threshold' => $request->low_stock_threshold
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Low stock threshold updated successfully',
            'data' => $setting
        ]);
    }

    /**
     * Toggle stock alert status
     */
    public function toggleStatus(): JsonResponse
    {
        $setting = StockSetting::first();
        
        if (!$setting) {
            $setting = StockSetting::create([
                'low_stock_threshold' => 10,
                'is_active' => true
            ]);
        } else {
            $setting->update([
                'is_active' => !$setting->is_active
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Stock alert status updated successfully',
            'data' => $setting
        ]);
    }

    /**
     * Get current threshold value only
     */
    public function getThreshold(): JsonResponse
    {
        $setting = StockSetting::first();
        $threshold = $setting ? $setting->low_stock_threshold : 10;

        return response()->json([
            'success' => true,
            'threshold' => $threshold,
            'is_active' => $setting ? $setting->is_active : true
        ]);
    }
} 