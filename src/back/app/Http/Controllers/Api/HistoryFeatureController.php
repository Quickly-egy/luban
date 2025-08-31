<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HistoryFeature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class HistoryFeatureController extends Controller
{
    // Public endpoint to get all active history features
    public function index()
    {
        $features = HistoryFeature::where('active', true)
            ->orderBy('order')
            ->get();
            
        return response()->json([
            'status' => 'success',
            'data' => $features
        ]);
    }

    // Protected endpoints below
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'icon' => 'nullable|string|max:255',
            'has_checkmark' => 'nullable|boolean',
            'order' => 'nullable|integer',
            'active' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        $feature = HistoryFeature::create($request->all());

        return response()->json([
            'status' => 'success',
            'data' => $feature
        ], 201);
    }

    public function show(HistoryFeature $historyFeature)
    {
        return response()->json([
            'status' => 'success',
            'data' => $historyFeature
        ]);
    }

    public function update(Request $request, HistoryFeature $historyFeature)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'icon' => 'nullable|string|max:255',
            'has_checkmark' => 'nullable|boolean',
            'order' => 'nullable|integer',
            'active' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        $historyFeature->update($request->all());

        return response()->json([
            'status' => 'success',
            'data' => $historyFeature
        ]);
    }

    public function destroy(HistoryFeature $historyFeature)
    {
        $historyFeature->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'History feature deleted successfully'
        ]);
    }

    public function updateOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'features' => 'required|array',
            'features.*.id' => 'required|exists:history_features,id',
            'features.*.order' => 'required|integer'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        foreach ($request->features as $featureData) {
            HistoryFeature::where('id', $featureData['id'])
                ->update(['order' => $featureData['order']]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'History features order updated successfully'
        ]);
    }
} 