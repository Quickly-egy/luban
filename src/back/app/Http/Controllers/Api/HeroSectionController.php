<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HeroSection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class HeroSectionController extends Controller
{
    // Public endpoint to get active hero section
    public function index()
    {
        $heroSection = HeroSection::where('active', true)
            ->latest()
            ->first();
            
        return response()->json([
            'status' => 'success',
            'data' => $heroSection
        ]);
    }

    // Protected endpoints below
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'subtitle' => 'required|string',
            'shop_button_text' => 'required|string|max:255',
            'shop_button_link' => 'required|string|max:255',
            'contact_button_text' => 'required|string|max:255',
            'contact_button_link' => 'required|string|max:255',
            'active' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        // If this is active, deactivate all other sections
        if ($request->input('active', true)) {
            HeroSection::where('active', true)->update(['active' => false]);
        }

        $heroSection = HeroSection::create($request->all());

        return response()->json([
            'status' => 'success',
            'data' => $heroSection
        ], 201);
    }

    public function show(HeroSection $heroSection)
    {
        return response()->json([
            'status' => 'success',
            'data' => $heroSection
        ]);
    }

    public function update(Request $request, HeroSection $heroSection)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'subtitle' => 'sometimes|required|string',
            'shop_button_text' => 'sometimes|required|string|max:255',
            'shop_button_link' => 'sometimes|required|string|max:255',
            'contact_button_text' => 'sometimes|required|string|max:255',
            'contact_button_link' => 'sometimes|required|string|max:255',
            'active' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        // If this is being activated, deactivate all other sections
        if ($request->input('active', false)) {
            HeroSection::where('id', '!=', $heroSection->id)
                ->where('active', true)
                ->update(['active' => false]);
        }

        $heroSection->update($request->all());

        return response()->json([
            'status' => 'success',
            'data' => $heroSection
        ]);
    }

    public function destroy(HeroSection $heroSection)
    {
        $heroSection->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Hero section deleted successfully'
        ]);
    }
} 