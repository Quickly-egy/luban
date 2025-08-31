<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Statistic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class StatisticController extends Controller
{
    // Public endpoint to get all active statistics
    public function index()
    {
        $statistics = Statistic::where('active', true)
            ->orderBy('order')
            ->get();
            
        return response()->json([
            'status' => 'success',
            'data' => $statistics
        ]);
    }

    // Protected endpoints below
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'value' => 'required|string|max:255',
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

        $statistic = Statistic::create($request->all());

        return response()->json([
            'status' => 'success',
            'data' => $statistic
        ], 201);
    }

    public function show(Statistic $statistic)
    {
        return response()->json([
            'status' => 'success',
            'data' => $statistic
        ]);
    }

    public function update(Request $request, Statistic $statistic)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'value' => 'sometimes|required|string|max:255',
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

        $statistic->update($request->all());

        return response()->json([
            'status' => 'success',
            'data' => $statistic
        ]);
    }

    public function destroy(Statistic $statistic)
    {
        $statistic->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Statistic deleted successfully'
        ]);
    }

    public function updateOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'statistics' => 'required|array',
            'statistics.*.id' => 'required|exists:statistics,id',
            'statistics.*.order' => 'required|integer'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        foreach ($request->statistics as $statisticData) {
            Statistic::where('id', $statisticData['id'])
                ->update(['order' => $statisticData['order']]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Statistics order updated successfully'
        ]);
    }
} 