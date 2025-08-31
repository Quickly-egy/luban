<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class PackageController extends Controller
{
    /**
     * عرض قائمة الباكيدج
     */
    public function index()
    {
        $packages = Package::with(['products', 'category'])->get();

        // Add prices to each package
        $packages->transform(function ($package) {
            $packageArray = $package->toArray();
            $packageArray['prices'] = $package->prices;
            return $packageArray;
        });

        return response()->json([
            'success' => true,
            'message' => 'تم استرجاع الباكيدج بنجاح',
            'data' => $packages
        ]);
    }

    /**
     * عرض باكيدج معين
     */
    public function show($id)
    {
        $package = Package::with(['products', 'category'])->find($id);
        
        if (!$package) {
            return response()->json([
                'success' => false,
                'message' => 'الباكيدج غير موجود'
            ], 404);
        }

        // Add prices to the package
        $responseData = $package->toArray();
        $responseData['prices'] = $package->prices;

        return response()->json([
            'success' => true,
            'message' => 'تم استرجاع الباكيدج بنجاح',
            'data' => $responseData
        ]);
    }

    /**
     * إضافة باكيدج جديد
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'total_price' => 'required|numeric|min:0',
            'price_usd' => 'required|numeric|min:0',
            'price_omr' => 'required|numeric|min:0',
            'price_bhd' => 'required|numeric|min:0',
            'price_kwd' => 'required|numeric|min:0',
            'price_qar' => 'required|numeric|min:0',
            'price_aed' => 'required|numeric|min:0',
            'price_sar' => 'required|numeric|min:0',
            'product_category_id' => 'nullable|exists:product_categories,id',
            'products' => 'required|array|min:1',
            'products.*.id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
            'main_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'secondary_images' => 'nullable|array',
            'secondary_images.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            // معالجة الصورة الرئيسية
            $mainImagePath = null;
            if ($request->hasFile('main_image')) {
                $mainImagePath = $request->file('main_image')->store('packages/main', 'public');
            }

            // معالجة الصور الفرعية
            $secondaryImagePaths = [];
            if ($request->hasFile('secondary_images')) {
                foreach ($request->file('secondary_images') as $image) {
                    $path = $image->store('packages/secondary', 'public');
                    $secondaryImagePaths[] = $path;
                }
            }

            // إنشاء الباكيدج
            $package = Package::create([
                'name' => $request->name,
                'description' => $request->description,
                'total_price' => $request->total_price,
                'price_usd' => $request->price_usd,
                'price_omr' => $request->price_omr,
                'price_bhd' => $request->price_bhd,
                'price_kwd' => $request->price_kwd,
                'price_qar' => $request->price_qar,
                'price_aed' => $request->price_aed,
                'price_sar' => $request->price_sar,
                'product_category_id' => $request->product_category_id,
                'main_image' => $mainImagePath,
                'secondary_images' => $secondaryImagePaths
            ]);

            // إضافة المنتجات للباكيدج
            foreach ($request->products as $product) {
                $package->products()->attach($product['id'], [
                    'quantity' => $product['quantity']
                ]);
            }

            DB::commit();

            // إرجاع الباكيدج مع المنتجات والأسعار
            $package->load(['products', 'category']);
            
            $responseData = $package->toArray();
            $responseData['prices'] = $package->prices;

            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء الباكيدج بنجاح',
                'data' => $responseData
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إنشاء الباكيدج',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * تحديث باكيدج
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'total_price' => 'required|numeric|min:0',
            'price_usd' => 'required|numeric|min:0',
            'price_omr' => 'required|numeric|min:0',
            'price_bhd' => 'required|numeric|min:0',
            'price_kwd' => 'required|numeric|min:0',
            'price_qar' => 'required|numeric|min:0',
            'price_aed' => 'required|numeric|min:0',
            'price_sar' => 'required|numeric|min:0',
            'product_category_id' => 'nullable|exists:product_categories,id',
            'products' => 'required|array|min:1',
            'products.*.id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
            'main_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'secondary_images' => 'nullable|array',
            'secondary_images.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048',
            'remove_secondary_images' => 'nullable|array',
            'remove_secondary_images.*' => 'string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $validator->errors()
            ], 422);
        }

        $package = Package::find($id);
        
        if (!$package) {
            return response()->json([
                'success' => false,
                'message' => 'الباكيدج غير موجود'
            ], 404);
        }

        try {
            DB::beginTransaction();

            // معالجة الصورة الرئيسية
            if ($request->hasFile('main_image')) {
                // حذف الصورة القديمة
                if ($package->main_image) {
                    Storage::disk('public')->delete($package->main_image);
                }
                $mainImagePath = $request->file('main_image')->store('packages/main', 'public');
                $package->main_image = $mainImagePath;
            }

            // معالجة الصور الفرعية
            $secondaryImagePaths = $package->secondary_images ?: [];

            // حذف الصور المحددة
            if ($request->has('remove_secondary_images')) {
                foreach ($request->remove_secondary_images as $imageToRemove) {
                    $key = array_search($imageToRemove, $secondaryImagePaths);
                    if ($key !== false) {
                        Storage::disk('public')->delete($imageToRemove);
                        unset($secondaryImagePaths[$key]);
                    }
                }
                $secondaryImagePaths = array_values($secondaryImagePaths);
            }

            // إضافة صور جديدة
            if ($request->hasFile('secondary_images')) {
                foreach ($request->file('secondary_images') as $image) {
                    $path = $image->store('packages/secondary', 'public');
                    $secondaryImagePaths[] = $path;
                }
            }

            // تحديث بيانات الباكيدج
            $package->update([
                'name' => $request->name,
                'description' => $request->description,
                'total_price' => $request->total_price,
                'price_usd' => $request->price_usd,
                'price_omr' => $request->price_omr,
                'price_bhd' => $request->price_bhd,
                'price_kwd' => $request->price_kwd,
                'price_qar' => $request->price_qar,
                'price_aed' => $request->price_aed,
                'price_sar' => $request->price_sar,
                'product_category_id' => $request->product_category_id,
                'secondary_images' => $secondaryImagePaths
            ]);

            // حذف المنتجات القديمة وإضافة المنتجات الجديدة
            $package->products()->detach();
            foreach ($request->products as $product) {
                $package->products()->attach($product['id'], [
                    'quantity' => $product['quantity']
                ]);
            }

            DB::commit();

            // إرجاع الباكيدج المحدث مع المنتجات والأسعار
            $package->load(['products', 'category']);
            
            $responseData = $package->toArray();
            $responseData['prices'] = $package->prices;

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث الباكيدج بنجاح',
                'data' => $responseData
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث الباكيدج',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * حذف باكيدج
     */
    public function destroy($id)
    {
        $package = Package::find($id);
        
        if (!$package) {
            return response()->json([
                'success' => false,
                'message' => 'الباكيدج غير موجود'
            ], 404);
        }

        try {
            DB::beginTransaction();

            // حذف علاقات المنتجات أولاً
            $package->products()->detach();
            // ثم حذف الباكيدج
            $package->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'تم حذف الباكيدج بنجاح'
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف الباكيدج'
            ], 500);
        }
    }

    /**
     * تفعيل/تعطيل الباكيدج
     */
    public function toggleStatus($id)
    {
        $package = Package::find($id);
        
        if (!$package) {
            return response()->json([
                'success' => false,
                'message' => 'الباكيدج غير موجود'
            ], 404);
        }

        $package->is_active = !$package->is_active;
        $package->save();

        return response()->json([
            'success' => true,
            'message' => $package->is_active ? 'تم تفعيل الباكيدج بنجاح' : 'تم تعطيل الباكيدج بنجاح',
            'data' => $package
        ]);
    }

    /**
     * تحديث الصورة الأساسية للباقة
     */
    public function updateMainImage(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'main_image' => 'required|image|mimes:jpeg,png,jpg,gif,webp'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $validator->errors()
            ], 422);
        }

        $package = Package::find($id);
        
        if (!$package) {
            return response()->json([
                'success' => false,
                'message' => 'الباقة غير موجودة'
            ], 404);
        }

        try {
            DB::beginTransaction();

            // حذف الصورة القديمة إذا كانت موجودة
            if ($package->main_image && Storage::disk('public')->exists($package->main_image)) {
                Storage::disk('public')->delete($package->main_image);
            }

            // رفع الصورة الجديدة
            $mainImagePath = $request->file('main_image')->store('packages/main', 'public');
            
            // تحديث الباقة
            $package->update([
                'main_image' => $mainImagePath
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث الصورة الأساسية بنجاح',
                'data' => [
                    'package_id' => $package->id,
                    'main_image' => $mainImagePath,
                    'main_image_url' => $package->main_image_url
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            
            // حذف الصورة المرفوعة في حالة الخطأ
            if (isset($mainImagePath) && Storage::disk('public')->exists($mainImagePath)) {
                Storage::disk('public')->delete($mainImagePath);
            }

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث الصورة الأساسية',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * إضافة صور فرعية للباقة
     */
    public function addSecondaryImages(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'secondary_images' => 'required|array|min:1|max:10',
            'secondary_images.*' => 'required|image|mimes:jpeg,png,jpg,gif,webp', // 5MB max per image
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $validator->errors()
            ], 422);
        }

        $package = Package::find($id);
        
        if (!$package) {
            return response()->json([
                'success' => false,
                'message' => 'الباقة غير موجودة'
            ], 404);
        }

        try {
            DB::beginTransaction();

            $existingImages = $package->secondary_images ?: [];
            $newImagePaths = [];

            // التحقق من عدد الصور الكلي (الموجودة + الجديدة)
            $totalImages = count($existingImages) + count($request->file('secondary_images'));
            if ($totalImages > 10) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن إضافة أكثر من 10 صور فرعية للباقة',
                    'current_count' => count($existingImages),
                    'max_allowed' => 10
                ], 422);
            }

            // رفع الصور الجديدة
            foreach ($request->file('secondary_images') as $image) {
                $path = $image->store('packages/secondary', 'public');
                $newImagePaths[] = $path;
                $existingImages[] = $path;
            }

            // تحديث الباقة
            $package->update([
                'secondary_images' => $existingImages
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'تم إضافة الصور الفرعية بنجاح',
                'data' => [
                    'package_id' => $package->id,
                    'added_images' => $newImagePaths,
                    'added_count' => count($newImagePaths),
                    'total_secondary_images' => count($existingImages),
                    'secondary_image_urls' => $package->secondary_image_urls
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            
            // حذف الصور المرفوعة في حالة الخطأ
            foreach ($newImagePaths as $imagePath) {
                if (Storage::disk('public')->exists($imagePath)) {
                    Storage::disk('public')->delete($imagePath);
                }
            }

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إضافة الصور الفرعية',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * حذف صور فرعية محددة من الباقة
     */
    public function removeSecondaryImages(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'image_paths' => 'required|array|min:1',
            'image_paths.*' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $validator->errors()
            ], 422);
        }

        $package = Package::find($id);
        
        if (!$package) {
            return response()->json([
                'success' => false,
                'message' => 'الباقة غير موجودة'
            ], 404);
        }

        try {
            DB::beginTransaction();

            $existingImages = $package->secondary_images ?: [];
            $imagesToRemove = $request->image_paths;
            $removedImages = [];
            $notFoundImages = [];
            $failedToDeleteFromStorage = [];

            // إضافة logging للتشخيص
            \Log::info('Before removal - Existing images:', $existingImages);
            \Log::info('Images to remove:', $imagesToRemove);

            // حذف الصور المحددة
            foreach ($imagesToRemove as $imageToRemove) {
                $key = array_search($imageToRemove, $existingImages);
                \Log::info("Searching for image: {$imageToRemove}, Found at key: " . ($key !== false ? $key : 'not found'));
                
                if ($key !== false) {
                    try {
                        // محاولة حذف الصورة من التخزين
                        if (Storage::disk('public')->exists($imageToRemove)) {
                            $deleteResult = Storage::disk('public')->delete($imageToRemove);
                            \Log::info("Delete result for {$imageToRemove}: " . ($deleteResult ? 'success' : 'failed'));
                            
                            if (!$deleteResult) {
                                $failedToDeleteFromStorage[] = $imageToRemove;
                            }
                        } else {
                            \Log::warning("File not found in storage: {$imageToRemove}");
                        }
                        
                        // إزالة من المصفوفة سواء نجح الحذف من التخزين أم لا
                        unset($existingImages[$key]);
                        $removedImages[] = $imageToRemove;
                        
                    } catch (\Exception $storageException) {
                        \Log::error("Failed to delete from storage: {$imageToRemove}, Error: " . $storageException->getMessage());
                        $failedToDeleteFromStorage[] = $imageToRemove;
                        
                        // إزالة من المصفوفة حتى لو فشل الحذف من التخزين
                        unset($existingImages[$key]);
                        $removedImages[] = $imageToRemove;
                    }
                } else {
                    $notFoundImages[] = $imageToRemove;
                }
            }

            // إعادة ترتيب المصفوفة
            $existingImages = array_values($existingImages);
            
            \Log::info('After removal - Remaining images:', $existingImages);

            // تحديث الباقة مع إجبار refresh
            $updateResult = $package->update([
                'secondary_images' => $existingImages
            ]);
            
            \Log::info('Package update result: ' . ($updateResult ? 'success' : 'failed'));

            // التأكد من التحديث بإعادة تحميل النموذج
            $package->refresh();
            
            \Log::info('Package secondary_images after refresh:', $package->secondary_images);

            DB::commit();

            $response = [
                'success' => true,
                'message' => 'تم حذف الصور المحددة بنجاح',
                'data' => [
                    'package_id' => $package->id,
                    'removed_images' => $removedImages,
                    'removed_count' => count($removedImages),
                    'remaining_secondary_images' => count($existingImages),
                    'remaining_images_array' => $existingImages,
                    'secondary_image_urls' => $package->fresh()->secondary_image_urls
                ]
            ];

            if (!empty($notFoundImages)) {
                $response['warnings']['not_found_images'] = $notFoundImages;
            }
            
            if (!empty($failedToDeleteFromStorage)) {
                $response['warnings']['failed_storage_deletion'] = $failedToDeleteFromStorage;
                $response['warnings']['storage_message'] = 'بعض الصور لم يتم حذفها من التخزين ولكن تم إزالتها من قاعدة البيانات';
            }

            return response()->json($response);

        } catch (\Exception $e) {
            DB::rollback();
            
            \Log::error('Error in removeSecondaryImages: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف الصور الفرعية',
                'error' => $e->getMessage(),
                'debug_info' => [
                    'existing_images' => $existingImages ?? [],
                    'images_to_remove' => $imagesToRemove ?? [],
                    'removed_images' => $removedImages ?? []
                ]
            ], 500);
        }
    }

    /**
     * استبدال جميع الصور الفرعية للباقة
     */
    public function replaceSecondaryImages(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'secondary_images' => 'required|array|min:1|max:10',
            'secondary_images.*' => 'required|image|mimes:jpeg,png,jpg,gif,webp', // 5MB max per image
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $validator->errors()
            ], 422);
        }

        $package = Package::find($id);
        
        if (!$package) {
            return response()->json([
                'success' => false,
                'message' => 'الباقة غير موجودة'
            ], 404);
        }

        try {
            DB::beginTransaction();

            $oldImages = $package->secondary_images ?: [];
            $newImagePaths = [];

            // رفع الصور الجديدة
            foreach ($request->file('secondary_images') as $image) {
                $path = $image->store('packages/secondary', 'public');
                $newImagePaths[] = $path;
            }

            // تحديث الباقة بالصور الجديدة
            $package->update([
                'secondary_images' => $newImagePaths
            ]);

            // حذف الصور القديمة بعد نجاح التحديث
            foreach ($oldImages as $oldImage) {
                if (Storage::disk('public')->exists($oldImage)) {
                    Storage::disk('public')->delete($oldImage);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'تم استبدال جميع الصور الفرعية بنجاح',
                'data' => [
                    'package_id' => $package->id,
                    'old_images_count' => count($oldImages),
                    'new_images_count' => count($newImagePaths),
                    'new_images' => $newImagePaths,
                    'secondary_image_urls' => $package->secondary_image_urls
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            
            // حذف الصور المرفوعة في حالة الخطأ
            foreach ($newImagePaths as $imagePath) {
                if (Storage::disk('public')->exists($imagePath)) {
                    Storage::disk('public')->delete($imagePath);
                }
            }

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء استبدال الصور الفرعية',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * جلب قائمة الصور الحالية للباقة (للتشخيص)
     */
    public function getPackageImages($id)
    {
        $package = Package::find($id);
        
        if (!$package) {
            return response()->json([
                'success' => false,
                'message' => 'الباقة غير موجودة'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'تم جلب صور الباقة بنجاح',
            'data' => [
                'package_id' => $package->id,
                'package_name' => $package->name,
                'main_image' => $package->main_image,
                'main_image_url' => $package->main_image_url,
                'secondary_images' => $package->secondary_images ?: [],
                'secondary_images_count' => count($package->secondary_images ?: []),
                'secondary_image_urls' => $package->secondary_image_urls,
                'storage_check' => [
                    'main_image_exists' => $package->main_image ? Storage::disk('public')->exists($package->main_image) : null,
                    'secondary_images_exist' => array_map(function($image) {
                        return [
                            'path' => $image,
                            'exists' => Storage::disk('public')->exists($image)
                        ];
                    }, $package->secondary_images ?: [])
                ]
            ]
        ]);
    }

    /**
     * حذف صورة فرعية واحدة بالـ index (API أبسط)
     */
    public function removeSecondaryImageByIndex(Request $request, $id, $imageIndex)
    {
        $package = Package::find($id);
        
        if (!$package) {
            return response()->json([
                'success' => false,
                'message' => 'الباقة غير موجودة'
            ], 404);
        }

        try {
            DB::beginTransaction();

            $existingImages = $package->secondary_images ?: [];
            
            // التحقق من صحة الـ index
            if (!isset($existingImages[$imageIndex])) {
                return response()->json([
                    'success' => false,
                    'message' => 'رقم الصورة غير صحيح',
                    'available_indexes' => array_keys($existingImages),
                    'total_images' => count($existingImages)
                ], 422);
            }

            $imageToRemove = $existingImages[$imageIndex];
            $removedSuccessfully = false;

            // محاولة حذف الصورة من التخزين
            try {
                if (Storage::disk('public')->exists($imageToRemove)) {
                    $removedSuccessfully = Storage::disk('public')->delete($imageToRemove);
                    \Log::info("Removed image from storage: {$imageToRemove}, Success: " . ($removedSuccessfully ? 'Yes' : 'No'));
                } else {
                    \Log::warning("Image not found in storage: {$imageToRemove}");
                }
            } catch (\Exception $storageException) {
                \Log::error("Failed to delete from storage: {$imageToRemove}, Error: " . $storageException->getMessage());
            }

            // إزالة الصورة من المصفوفة
            unset($existingImages[$imageIndex]);
            
            // إعادة ترتيب المصفوفة لإزالة الفجوات في الـ indexes
            $existingImages = array_values($existingImages);

            // تحديث الباقة
            $package->update([
                'secondary_images' => $existingImages
            ]);

            // إجبار إعادة تحميل النموذج
            $package->refresh();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'تم حذف الصورة بنجاح',
                'data' => [
                    'package_id' => $package->id,
                    'removed_image' => $imageToRemove,
                    'removed_index' => $imageIndex,
                    'storage_removal_success' => $removedSuccessfully,
                    'remaining_images_count' => count($existingImages),
                    'remaining_images' => $existingImages,
                    'secondary_image_urls' => $package->fresh()->secondary_image_urls
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            
            \Log::error('Error in removeSecondaryImageByIndex: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف الصورة',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * حذف صورة فرعية واحدة بالمسار (API مبسط)
     */
    public function removeSecondaryImageByPath(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'image_path' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $validator->errors()
            ], 422);
        }

        $package = Package::find($id);
        
        if (!$package) {
            return response()->json([
                'success' => false,
                'message' => 'الباقة غير موجودة'
            ], 404);
        }

        try {
            DB::beginTransaction();

            $existingImages = $package->secondary_images ?: [];
            $imageToRemove = $request->image_path;
            
            // البحث عن الصورة في المصفوفة
            $imageIndex = array_search($imageToRemove, $existingImages);
            
            if ($imageIndex === false) {
                return response()->json([
                    'success' => false,
                    'message' => 'الصورة غير موجودة في الباقة',
                    'searched_for' => $imageToRemove,
                    'available_images' => $existingImages
                ], 404);
            }

            $removedSuccessfully = false;

            // محاولة حذف الصورة من التخزين
            try {
                if (Storage::disk('public')->exists($imageToRemove)) {
                    $removedSuccessfully = Storage::disk('public')->delete($imageToRemove);
                    \Log::info("Removed image from storage: {$imageToRemove}, Success: " . ($removedSuccessfully ? 'Yes' : 'No'));
                } else {
                    \Log::warning("Image not found in storage: {$imageToRemove}");
                }
            } catch (\Exception $storageException) {
                \Log::error("Failed to delete from storage: {$imageToRemove}, Error: " . $storageException->getMessage());
            }

            // إزالة الصورة من المصفوفة
            unset($existingImages[$imageIndex]);
            
            // إعادة ترتيب المصفوفة
            $existingImages = array_values($existingImages);

            // تحديث الباقة
            $package->update([
                'secondary_images' => $existingImages
            ]);

            // إجبار إعادة تحميل النموذج
            $package->refresh();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'تم حذف الصورة بنجاح',
                'data' => [
                    'package_id' => $package->id,
                    'removed_image' => $imageToRemove,
                    'removed_index' => $imageIndex,
                    'storage_removal_success' => $removedSuccessfully,
                    'remaining_images_count' => count($existingImages),
                    'remaining_images' => $existingImages,
                    'secondary_image_urls' => $package->fresh()->secondary_image_urls
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            
            \Log::error('Error in removeSecondaryImageByPath: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف الصورة',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 