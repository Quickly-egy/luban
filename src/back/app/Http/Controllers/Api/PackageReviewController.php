<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\PackageReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class PackageReviewController extends Controller
{
    public function store(Request $request, Package $package)
    {
        $validator = Validator::make($request->all(), [
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
            'reviewer_name' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'خطأ في البيانات المدخلة',
                'errors' => $validator->errors()
            ], 422);
        }

        $review = new PackageReview($request->all());
        $review->package_id = $package->id;
        
        if (Auth::guard('customer')->check()) {
            $review->customer_id = Auth::guard('customer')->id();
        }

        $review->save();

        return response()->json([
            'status' => true,
            'message' => 'تم إضافة التقييم بنجاح',
            'data' => $review->load('customer')
        ]);
    }

    public function update(Request $request, Package $package, PackageReview $review)
    {
        if ($review->package_id !== $package->id) {
            return response()->json([
                'status' => false,
                'message' => 'التقييم غير موجود'
            ], 404);
        }

        if (Auth::guard('customer')->check() && $review->customer_id !== Auth::guard('customer')->id()) {
            return response()->json([
                'status' => false,
                'message' => 'غير مصرح لك بتعديل هذا التقييم'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
            'reviewer_name' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'خطأ في البيانات المدخلة',
                'errors' => $validator->errors()
            ], 422);
        }

        $review->update($request->all());

        return response()->json([
            'status' => true,
            'message' => 'تم تحديث التقييم بنجاح',
            'data' => $review->load('customer')
        ]);
    }

    public function destroy(Package $package, PackageReview $review)
    {
        if ($review->package_id !== $package->id) {
            return response()->json([
                'status' => false,
                'message' => 'التقييم غير موجود'
            ], 404);
        }

        if (Auth::guard('customer')->check() && $review->customer_id !== Auth::guard('customer')->id()) {
            return response()->json([
                'status' => false,
                'message' => 'غير مصرح لك بحذف هذا التقييم'
            ], 403);
        }

        $review->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف التقييم بنجاح'
        ]);
    }
} 