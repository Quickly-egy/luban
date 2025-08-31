<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContactInfo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ContactInfoController extends Controller
{
    public function index()
    {
        $contactInfo = ContactInfo::first();
        return response()->json([
            'status' => 'success',
            'data' => $contactInfo
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'address' => 'required|string',
            'phone' => 'required|string',
            'email' => 'required|email',
            'website' => 'nullable|url',
            'facebook' => 'nullable|url',
            'instagram' => 'nullable|url',
            'twitter' => 'nullable|url',
            'tiktok' => 'nullable|url',
            'youtube' => 'nullable|url',
            'google_map_link' => 'nullable|url'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        // Delete existing contact info if exists (since we only want one record)
        ContactInfo::truncate();

        $contactInfo = ContactInfo::create($request->all());

        return response()->json([
            'status' => 'success',
            'message' => 'Contact information created successfully',
            'data' => $contactInfo
        ], 201);
    }

    public function update(Request $request)
    {
        $contactInfo = ContactInfo::first();
        
        if (!$contactInfo) {
            return response()->json([
                'status' => 'error',
                'message' => 'Contact information not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'address' => 'required|string',
            'phone' => 'required|string',
            'email' => 'required|email',
            'website' => 'nullable|url',
            'facebook' => 'nullable|url',
            'instagram' => 'nullable|url',
            'twitter' => 'nullable|url',
            'tiktok' => 'nullable|url',
            'youtube' => 'nullable|url',
            'google_map_link' => 'nullable|url'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $contactInfo->update($request->all());

        return response()->json([
            'status' => 'success',
            'message' => 'Contact information updated successfully',
            'data' => $contactInfo
        ]);
    }
}
