<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Newsletter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class NewsletterController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum')->except(['subscribe']);
    }

    public function subscribe(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|unique:newsletters,email'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first()
            ], 422);
        }

        $newsletter = Newsletter::create([
            'email' => $request->email
        ]);

        return response()->json([
            'status' => true,
            'message' => 'تم الاشتراك في النشرة الإخبارية بنجاح',
            'data' => $newsletter
        ], 201);
    }

    public function index()
    {
        $subscribers = Newsletter::latest()->get();
        
        return response()->json([
            'status' => true,
            'data' => $subscribers
        ]);
    }

    public function destroy(Newsletter $newsletter)
    {
        $newsletter->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف المشترك بنجاح'
        ]);
    }
} 