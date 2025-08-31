<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FaqController extends Controller
{
    public function index()
    {
        $query = Faq::with('category');
        
        // إذا كان المستخدم غير مصرح له، اعرض فقط الأسئلة من الفئات النشطة
        if (!auth('sanctum')->check()) {
            $query->whereHas('category', function($q) {
                $q->where('status', 'active');
            });
        }
        
        $faqs = $query->get();
        
        // Group FAQs by category
        $groupedFaqs = $faqs->groupBy('category_id')
            ->map(function($categoryFaqs) {
                $category = $categoryFaqs->first()->category;
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'faqs' => $categoryFaqs->map(function($faq) {
                        return [
                            'id' => $faq->id,
                            'question' => $faq->question,
                            'answer' => $faq->answer,
                            'created_at' => $faq->created_at,
                            'updated_at' => $faq->updated_at
                        ];
                    })->values()
                ];
            })->values();

        return response()->json([
            'status' => 'success',
            'data' => $groupedFaqs
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_id' => 'required|exists:faq_categories,id',
            'question' => 'required|string',
            'answer' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $faq = Faq::create($request->all());

        return response()->json([
            'status' => 'success',
            'message' => 'FAQ created successfully',
            'data' => $faq
        ], 201);
    }

    public function show(Faq $faq)
    {
        $faq->load('category');
        return response()->json([
            'status' => 'success',
            'data' => $faq
        ]);
    }

    public function update(Request $request, Faq $faq)
    {
        $validator = Validator::make($request->all(), [
            'category_id' => 'required|exists:faq_categories,id',
            'question' => 'required|string',
            'answer' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $faq->update($request->all());

        return response()->json([
            'status' => 'success',
            'message' => 'FAQ updated successfully',
            'data' => $faq
        ]);
    }

    public function destroy($id)
    {
        try {
            // Find the FAQ by ID, including soft deleted records
            $faq = Faq::withTrashed()->findOrFail($id);
            
            // Permanently delete the FAQ
            $result = $faq->forceDelete();

        return response()->json([
            'status' => 'success',
                'message' => 'FAQ deleted successfully',
                'result' => $result
        ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete FAQ',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
