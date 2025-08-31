<?php

namespace App\Http\Controllers;

use App\Models\NewsCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class NewsCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        try {
            $categories = NewsCategory::orderBy('created_at', 'desc')->get();
            
            return response()->json([
                'success' => true,
                'data' => $categories,
                'message' => 'تم جلب فئات الأخبار بنجاح'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب فئات الأخبار',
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
                'name' => 'required|string|max:255|unique:news_categories,name',
            ], [
                'name.required' => 'اسم الفئة مطلوب',
                'name.string' => 'اسم الفئة يجب أن يكون نص',
                'name.max' => 'اسم الفئة يجب ألا يزيد عن 255 حرف',
                'name.unique' => 'اسم الفئة موجود مسبقاً',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            $category = NewsCategory::create($request->only(['name']));

            return response()->json([
                'success' => true,
                'data' => $category,
                'message' => 'تم إنشاء فئة الأخبار بنجاح'
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إنشاء فئة الأخبار',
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
            $category = NewsCategory::find($id);

            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'فئة الأخبار غير موجودة'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $category,
                'message' => 'تم جلب فئة الأخبار بنجاح'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب فئة الأخبار',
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
            $category = NewsCategory::find($id);

            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'فئة الأخبار غير موجودة'
                ], 404);
            }

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:news_categories,name,' . $id,
            ], [
                'name.required' => 'اسم الفئة مطلوب',
                'name.string' => 'اسم الفئة يجب أن يكون نص',
                'name.max' => 'اسم الفئة يجب ألا يزيد عن 255 حرف',
                'name.unique' => 'اسم الفئة موجود مسبقاً',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            $category->update($request->only(['name']));

            return response()->json([
                'success' => true,
                'data' => $category,
                'message' => 'تم تحديث فئة الأخبار بنجاح'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث فئة الأخبار',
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
            $category = NewsCategory::find($id);

            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'فئة الأخبار غير موجودة'
                ], 404);
            }

            $category->delete();

            return response()->json([
                'success' => true,
                'message' => 'تم حذف فئة الأخبار بنجاح'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف فئة الأخبار',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
