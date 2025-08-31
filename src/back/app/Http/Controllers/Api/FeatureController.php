<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Feature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FeatureController extends Controller
{
    // Public endpoint to get all active features
    public function index()
    {
        $features = Feature::where('active', true)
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
            'subtitle' => 'required|string|max:255',
            'icon' => 'nullable|string|max:255',
            'order' => 'nullable|integer',
            'active' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        $feature = Feature::create($request->all());

        return response()->json([
            'status' => 'success',
            'data' => $feature
        ], 201);
    }

    public function show(Feature $feature)
    {
        return response()->json([
            'status' => 'success',
            'data' => $feature
        ]);
    }

    public function update(Request $request, Feature $feature)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'subtitle' => 'sometimes|required|string|max:255',
            'icon' => 'nullable|string|max:255',
            'order' => 'nullable|integer',
            'active' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        $feature->update($request->all());

        return response()->json([
            'status' => 'success',
            'data' => $feature
        ]);
    }

    public function destroy(Feature $feature)
    {
        $feature->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Feature deleted successfully'
        ]);
    }

    public function updateOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'features' => 'required|array',
            'features.*.id' => 'required|exists:features,id',
            'features.*.order' => 'required|integer'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        foreach ($request->features as $featureData) {
            Feature::where('id', $featureData['id'])
                ->update(['order' => $featureData['order']]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Features order updated successfully'
        ]);
    }
} 