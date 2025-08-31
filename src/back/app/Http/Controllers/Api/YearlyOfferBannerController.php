<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\YearlyOfferBanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class YearlyOfferBannerController extends Controller
{
    /**
     * Display a listing of the banners.
     */
    public function index()
    {
        $banners = YearlyOfferBanner::where('is_active', true)->get();
        return response()->json(['data' => $banners]);
    }

    /**
     * Store a newly created banner.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $path = $image->store('banners', 'public');

            $banner = YearlyOfferBanner::create([
                'image_path' => $path,
                'is_active' => true
            ]);

            return response()->json(['data' => $banner], 201);
        }

        return response()->json(['error' => 'No image file provided'], 400);
    }

    /**
     * Update the specified banner.
     */
    public function update(Request $request, YearlyOfferBanner $banner)
    {
        $validator = Validator::make($request->all(), [
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'is_active' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->hasFile('image')) {
            // Delete old image
            if ($banner->image_path) {
                Storage::disk('public')->delete($banner->image_path);
            }

            // Store new image
            $image = $request->file('image');
            $path = $image->store('banners', 'public');
            $banner->image_path = $path;
        }

        if ($request->has('is_active')) {
            $banner->is_active = $request->is_active;
        }

        $banner->save();

        return response()->json(['data' => $banner]);
    }

    /**
     * Remove the specified banner.
     */
    public function destroy(YearlyOfferBanner $banner)
    {
        if ($banner->image_path) {
            Storage::disk('public')->delete($banner->image_path);
        }
        
        $banner->delete();

        return response()->json(null, 204);
    }
} 