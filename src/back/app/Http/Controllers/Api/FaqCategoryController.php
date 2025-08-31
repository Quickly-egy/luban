<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FaqCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class FaqCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = FaqCategory::query();
        
        // إذا كان المستخدم مصرح له (لديه توكن صحيح)، اعرض جميع الفئات
        // وإلا اعرض فقط الفئات النشطة
        if (!auth('sanctum')->check()) {
            $query->where('status', 'active');
        }
        
        // If include_empty=true is not provided, only return categories with FAQs
        if (!$request->query('include_empty', false)) {
            $query->has('faqs');
        }
        
        // Get categories with faqs count
        $categories = $query->withCount('faqs')
            ->get()
            ->map(function($category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'status' => $category->status,
                    'faqs_count' => (int) $category->faqs_count // Cast to integer to ensure it's not null
                ];
            });

        return response()->json([
            'status' => 'success',
            'data' => $categories
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $category = FaqCategory::create($request->all());

        return response()->json([
            'status' => 'success',
            'message' => 'Category created successfully',
            'data' => $category
        ], 201);
    }

    public function show(FaqCategory $category)
    {
        $category->load('faqs');
        return response()->json([
            'status' => 'success',
            'data' => $category
        ]);
    }

    public function update(Request $request, $id)
    {
        // Find the category by ID
        $category = FaqCategory::findOrFail($id);
        
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();
            
            // Direct update of the model
            $category->name = $request->name;
            $result = $category->save();
            
            DB::commit();
            
            return response()->json([
                'status' => 'success',
                'message' => 'Category updated successfully',
                'data' => $category->fresh(),
                'category_id' => $category->id
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update category',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            // Find the category by ID
            $category = FaqCategory::withTrashed()->findOrFail($id);
            
            // First detach any relationships
            foreach ($category->faqs as $faq) {
                $faq->forceDelete();
            }
            
            // Now delete the category
            $result = $category->forceDelete();
            
            return response()->json([
                'status' => 'success',
                'message' => 'Category deleted successfully',
                'result' => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete category',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function toggleStatus($id)
    {
        try {
            $category = FaqCategory::findOrFail($id);
            
            // Toggle status between active and inactive
            $newStatus = $category->status === 'active' ? 'inactive' : 'active';
            $category->status = $newStatus;
            $category->save();
            
            return response()->json([
                'status' => 'success',
                'message' => 'Category status updated successfully',
                'data' => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'status' => $category->status
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update category status',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
