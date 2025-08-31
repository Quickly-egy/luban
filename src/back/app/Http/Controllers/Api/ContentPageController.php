<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContentPage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ContentPageController extends Controller
{
    public function __construct()
    {
        // تم نقل التحكم في المصادقة إلى ملف routes/api.php
    }

    public function index()
    {
        // للمدراء: عرض جميع الصفحات (نشطة وغير نشطة)
        $pages = ContentPage::all();
        
        return response()->json([
            'status' => 'success',
            'data' => $pages
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'status' => 'nullable|in:active,inactive'
        ]);

        $page = ContentPage::create([
            'title' => $request->title,
            'content' => $request->content,
            'status' => $request->status ?? 'active',
            'slug' => Str::slug($request->title)
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Content page created successfully',
            'data' => $page
        ], 201);
    }

    public function show($id)
    {
        $page = ContentPage::findOrFail($id);
        
        return response()->json([
            'status' => 'success',
            'data' => $page
        ]);
    }

    public function getBySlug($slug)
    {
        $page = ContentPage::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();
        
        return response()->json([
            'status' => 'success',
            'data' => $page
        ]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'status' => 'nullable|in:active,inactive'
        ]);

        $page = ContentPage::findOrFail($id);
        
        $page->update([
            'title' => $request->title,
            'content' => $request->content,
            'status' => $request->status ?? $page->status
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Content page updated successfully',
            'data' => $page
        ]);
    }

    public function destroy($id)
    {
        $page = ContentPage::findOrFail($id);
        $page->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Content page deleted successfully'
        ]);
    }
}
