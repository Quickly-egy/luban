<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HomeSlider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class HomeSliderController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum')->except(['index']);
    }

    public function index()
    {
        $sliders = HomeSlider::where('status', 'active')
            ->orderBy('order')
            ->get();
        
        return response()->json([
            'status' => 'success',
            'data' => $sliders
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'desktop_image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
            'mobile_image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
            'order' => 'nullable|integer|min:0',
            'status' => 'nullable|in:active,inactive'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        // حفظ الصور
        $desktopImage = $request->file('desktop_image');
        $mobileImage = $request->file('mobile_image');

        $desktopPath = $desktopImage->store('sliders/desktop', 'public');
        $mobilePath = $mobileImage->store('sliders/mobile', 'public');

        $slider = HomeSlider::create([
            'desktop_image' => $desktopPath,
            'mobile_image' => $mobilePath,
            'order' => $request->order,
            'status' => $request->status ?? 'active'
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Slider created successfully',
            'data' => $slider
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $slider = HomeSlider::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'desktop_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'mobile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'order' => 'nullable|integer|min:0',
            'status' => 'nullable|in:active,inactive'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        // تحديث الصور إذا تم تقديمها
        if ($request->hasFile('desktop_image')) {
            // حذف الصورة القديمة
            Storage::disk('public')->delete($slider->desktop_image);
            // حفظ الصورة الجديدة
            $desktopPath = $request->file('desktop_image')->store('sliders/desktop', 'public');
            $slider->desktop_image = $desktopPath;
        }

        if ($request->hasFile('mobile_image')) {
            // حذف الصورة القديمة
            Storage::disk('public')->delete($slider->mobile_image);
            // حفظ الصورة الجديدة
            $mobilePath = $request->file('mobile_image')->store('sliders/mobile', 'public');
            $slider->mobile_image = $mobilePath;
        }

        // تحديث البيانات الأخرى
        if ($request->has('order')) {
            $slider->order = $request->order;
        }
        if ($request->has('status')) {
            $slider->status = $request->status;
        }

        $slider->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Slider updated successfully',
            'data' => $slider
        ]);
    }

    public function destroy($id)
    {
        $slider = HomeSlider::findOrFail($id);

        // حذف الصور
        Storage::disk('public')->delete($slider->desktop_image);
        Storage::disk('public')->delete($slider->mobile_image);

        $slider->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Slider deleted successfully'
        ]);
    }

    public function updateOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'sliders' => 'required|array',
            'sliders.*.id' => 'required|exists:home_sliders,id',
            'sliders.*.order' => 'required|integer|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        foreach ($request->sliders as $item) {
            HomeSlider::where('id', $item['id'])->update(['order' => $item['order']]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Sliders order updated successfully'
        ]);
    }
}
