<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Label;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class LabelController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Label::query();

        // Filter by active status if provided
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('color', 'like', "%{$search}%");
            });
        }

        $labels = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $labels
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:labels,name',
            'color' => 'required|string|max:50',
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $label = Label::create([
            'name' => $request->name,
            'color' => $request->color,
            'is_active' => $request->boolean('is_active', true)
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Label created successfully',
            'data' => $label
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Label $label): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $label
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Label $label): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:labels,name,' . $label->id,
            'color' => 'required|string|max:50',
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $label->update([
            'name' => $request->name,
            'color' => $request->color,
            'is_active' => $request->boolean('is_active', $label->is_active)
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Label updated successfully',
            'data' => $label->fresh()
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Label $label): JsonResponse
    {
        $label->delete();

        return response()->json([
            'success' => true,
            'message' => 'Label deleted successfully'
        ]);
    }

    /**
     * Toggle label status
     */
    public function toggleStatus(Label $label): JsonResponse
    {
        $label->update([
            'is_active' => !$label->is_active
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Label status updated successfully',
            'data' => $label->fresh()
        ]);
    }
} 