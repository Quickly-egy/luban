<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\NewsCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class ArticleController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        try {
            $articles = Article::with('newsCategory')
                ->orderBy('publish_date', 'desc')
                ->get();
            
            return response()->json([
                'success' => true,
                'data' => $articles,
                'message' => 'تم جلب المقالات بنجاح'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب المقالات',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'news_category_id' => 'required|exists:news_categories,id',
                'title' => 'required|string|max:255',
                'short_description' => 'required|string',
                'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
                'publish_date' => 'required|date',
                'tags' => 'nullable|array',
                'tags.*' => 'string|max:50',
                'publisher_name' => 'required|string|max:255',
                'publisher_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
                'publisher_description' => 'nullable|string',
                'content' => 'required|string',
            ], [
                'news_category_id.required' => 'فئة الأخبار مطلوبة',
                'news_category_id.exists' => 'فئة الأخبار غير موجودة',
                'title.required' => 'عنوان المقال مطلوب',
                'title.max' => 'عنوان المقال يجب ألا يزيد عن 255 حرف',
                'short_description.required' => 'الوصف القصير مطلوب',
                'image.image' => 'يجب أن يكون الملف صورة',
                'image.mimes' => 'يجب أن تكون الصورة من نوع: jpeg, png, jpg, gif',
                'image.max' => 'حجم الصورة يجب ألا يزيد عن 2 ميجابايت',
                'publish_date.required' => 'تاريخ النشر مطلوب',
                'publish_date.date' => 'تاريخ النشر يجب أن يكون تاريخ صحيح',
                'tags.array' => 'التاجات يجب أن تكون مصفوفة',
                'tags.*.string' => 'كل تاج يجب أن يكون نص',
                'tags.*.max' => 'كل تاج يجب ألا يزيد عن 50 حرف',
                'publisher_name.required' => 'اسم الناشر مطلوب',
                'publisher_name.max' => 'اسم الناشر يجب ألا يزيد عن 255 حرف',
                'publisher_image.image' => 'يجب أن يكون ملف صورة الناشر صورة',
                'publisher_image.mimes' => 'يجب أن تكون صورة الناشر من نوع: jpeg, png, jpg, gif',
                'publisher_image.max' => 'حجم صورة الناشر يجب ألا يزيد عن 2 ميجابايت',
                'content.required' => 'محتوى المقال مطلوب',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            $data = $request->only([
                'news_category_id', 'title', 'short_description', 'publish_date',
                'tags', 'publisher_name', 'publisher_description', 'content'
            ]);

            // Handle article image upload
            if ($request->hasFile('image')) {
                $image = $request->file('image');
                $imagePath = $image->store('articles', 'public');
                $data['image'] = $imagePath;
            }

            // Handle publisher image upload
            if ($request->hasFile('publisher_image')) {
                $publisherImage = $request->file('publisher_image');
                $publisherImagePath = $publisherImage->store('publishers', 'public');
                $data['publisher_image'] = $publisherImagePath;
            }

            $article = Article::create($data);
            $article->load('newsCategory');

            return response()->json([
                'success' => true,
                'data' => $article,
                'message' => 'تم إنشاء المقال بنجاح'
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إنشاء المقال',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        try {
            $article = Article::with('newsCategory')->find($id);

            if (!$article) {
                return response()->json([
                    'success' => false,
                    'message' => 'المقال غير موجود'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $article,
                'message' => 'تم جلب المقال بنجاح'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب المقال',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        try {
            $article = Article::find($id);

            if (!$article) {
                return response()->json([
                    'success' => false,
                    'message' => 'المقال غير موجود'
                ], 404);
            }

            $validator = Validator::make($request->all(), [
                'news_category_id' => 'required|exists:news_categories,id',
                'title' => 'required|string|max:255',
                'short_description' => 'required|string',
                'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
                'publish_date' => 'required|date',
                'tags' => 'nullable|array',
                'tags.*' => 'string|max:50',
                'publisher_name' => 'required|string|max:255',
                'publisher_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
                'publisher_description' => 'nullable|string',
                'content' => 'required|string',
            ], [
                'news_category_id.required' => 'فئة الأخبار مطلوبة',
                'news_category_id.exists' => 'فئة الأخبار غير موجودة',
                'title.required' => 'عنوان المقال مطلوب',
                'title.max' => 'عنوان المقال يجب ألا يزيد عن 255 حرف',
                'short_description.required' => 'الوصف القصير مطلوب',
                'image.image' => 'يجب أن يكون الملف صورة',
                'image.mimes' => 'يجب أن تكون الصورة من نوع: jpeg, png, jpg, gif',
                'image.max' => 'حجم الصورة يجب ألا يزيد عن 2 ميجابايت',
                'publish_date.required' => 'تاريخ النشر مطلوب',
                'publish_date.date' => 'تاريخ النشر يجب أن يكون تاريخ صحيح',
                'tags.array' => 'التاجات يجب أن تكون مصفوفة',
                'tags.*.string' => 'كل تاج يجب أن يكون نص',
                'tags.*.max' => 'كل تاج يجب ألا يزيد عن 50 حرف',
                'publisher_name.required' => 'اسم الناشر مطلوب',
                'publisher_name.max' => 'اسم الناشر يجب ألا يزيد عن 255 حرف',
                'publisher_image.image' => 'يجب أن يكون ملف صورة الناشر صورة',
                'publisher_image.mimes' => 'يجب أن تكون صورة الناشر من نوع: jpeg, png, jpg, gif',
                'publisher_image.max' => 'حجم صورة الناشر يجب ألا يزيد عن 2 ميجابايت',
                'content.required' => 'محتوى المقال مطلوب',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            $data = $request->only([
                'news_category_id', 'title', 'short_description', 'publish_date',
                'tags', 'publisher_name', 'publisher_description', 'content'
            ]);

            // Handle article image upload
            if ($request->hasFile('image')) {
                // Delete old image if exists
                if ($article->image && Storage::disk('public')->exists($article->image)) {
                    Storage::disk('public')->delete($article->image);
                }

                $image = $request->file('image');
                $imagePath = $image->store('articles', 'public');
                $data['image'] = $imagePath;
            }

            // Handle publisher image upload
            if ($request->hasFile('publisher_image')) {
                // Delete old publisher image if exists
                if ($article->publisher_image && Storage::disk('public')->exists($article->publisher_image)) {
                    Storage::disk('public')->delete($article->publisher_image);
                }

                $publisherImage = $request->file('publisher_image');
                $publisherImagePath = $publisherImage->store('publishers', 'public');
                $data['publisher_image'] = $publisherImagePath;
            }

            $article->update($data);
            $article->load('newsCategory');

            return response()->json([
                'success' => true,
                'data' => $article,
                'message' => 'تم تحديث المقال بنجاح'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث المقال',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        try {
            $article = Article::find($id);

            if (!$article) {
                return response()->json([
                    'success' => false,
                    'message' => 'المقال غير موجود'
                ], 404);
            }

            // Delete images if exist
            if ($article->image && Storage::disk('public')->exists($article->image)) {
                Storage::disk('public')->delete($article->image);
            }

            if ($article->publisher_image && Storage::disk('public')->exists($article->publisher_image)) {
                Storage::disk('public')->delete($article->publisher_image);
            }

            $article->delete();

            return response()->json([
                'success' => true,
                'message' => 'تم حذف المقال بنجاح'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف المقال',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get articles by category
     *
     * @param  int  $categoryId
     * @return \Illuminate\Http\Response
     */
    public function getByCategory($categoryId)
    {
        try {
            $category = NewsCategory::find($categoryId);

            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'فئة الأخبار غير موجودة'
                ], 404);
            }

            $articles = Article::with('newsCategory')
                ->where('news_category_id', $categoryId)
                ->orderBy('publish_date', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $articles,
                'category' => $category,
                'message' => 'تم جلب مقالات الفئة بنجاح'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب مقالات الفئة',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
