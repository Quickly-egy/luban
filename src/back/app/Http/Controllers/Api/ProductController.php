<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Models\Package;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['category', 'label', 'tax', 'warehouseProducts.warehouse']);

        // Filter by availability
        if ($request->has('is_available')) {
            $query->where('is_available', $request->boolean('is_available'));
        }

        // Filter by category
        if ($request->has('category_id')) {
            $query->where('category_id', $request->get('category_id'));
        }

        // Filter by label
        if ($request->has('label_id')) {
            $query->where('label_id', $request->get('label_id'));
        }

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // Price range filter
        if ($request->has('min_price')) {
            $query->where('selling_price', '>=', $request->get('min_price'));
        }

        if ($request->has('max_price')) {
            $query->where('selling_price', '<=', $request->get('max_price'));
        }

        // Stock filter - فلترة حسب المخزون
        if ($request->has('stock_status')) {
            switch ($request->get('stock_status')) {
                case 'in_stock':
                    $query->whereHas('warehouseProducts', function ($q) {
                        $q->whereRaw('quantity - sold_units > 10');
                    });
                    break;
                case 'available':
                    $query->whereHas('warehouseProducts', function ($q) {
                        $q->whereRaw('quantity > sold_units');
                    });
                    break;
                case 'out_of_stock':
                    $query->whereDoesntHave('warehouseProducts', function ($q) {
                        $q->whereRaw('quantity > sold_units');
                    });
                    break;
                case 'low_stock':
                    $query->whereHas('warehouseProducts', function ($q) {
                        $q->whereRaw('quantity - sold_units > 0 AND quantity - sold_units <= 10');
                    });
                    break;
            }
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        $query->orderBy($sortBy, $sortDirection);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $products = $query->paginate($perPage);

        // إضافة معلومات المخازن لكل منتج
        $products->getCollection()->transform(function ($product) {
            // حساب إجمالي الكمية والكمية المتاحة
            $totalQuantity = $product->warehouseProducts->sum('quantity');
            $totalSoldUnits = $product->warehouseProducts->sum('sold_units');
            $totalAvailable = $totalQuantity - $totalSoldUnits;

            // تفاصيل المخازن
            $warehouseDetails = $product->warehouseProducts->map(function ($warehouseProduct) {
                return [
                    'warehouse_id' => $warehouseProduct->warehouse_id,
                    'warehouse_name' => $warehouseProduct->warehouse->name ?? 'غير محدد',
                    'quantity' => $warehouseProduct->quantity,
                    'sold_units' => $warehouseProduct->sold_units,
                    'available_stock' => $warehouseProduct->quantity - $warehouseProduct->sold_units,
                ];
            });

            // تحديد حالة المخزون
            $stockStatus = $this->getStockStatusCode($totalAvailable);

            // إضافة البيانات للمنتج
            $productArray = $product->toArray();
            $productArray['warehouse_info'] = [
                'total_quantity' => $totalQuantity,
                'total_sold_units' => $totalSoldUnits,
                'total_available' => $totalAvailable,
                'warehouses_count' => $product->warehouseProducts->count(),
                'warehouse_details' => $warehouseDetails,
            ];

            // إضافة حالة المخزون
            $productArray['stock_status'] = $stockStatus;

            // Add prices to product array
            $productArray['prices'] = $product->prices;

            return $productArray;
        });

        return response()->json([
            'success' => true,
            'data' => $products
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:products',
            'sku' => 'required|string|max:100|unique:products',
            'description' => 'nullable|string',
            'weight' => 'nullable|string|max:255',
            'main_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'secondary_images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'banner_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'purchase_cost' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'price_usd' => 'required|numeric|min:0',
            'price_omr' => 'required|numeric|min:0',
            'price_bhd' => 'required|numeric|min:0',
            'price_kwd' => 'required|numeric|min:0',
            'price_qar' => 'required|numeric|min:0',
            'price_aed' => 'required|numeric|min:0',
            'price_sar' => 'required|numeric|min:0',
            'category_id' => 'required|exists:product_categories,id',
            'label_id' => 'nullable|exists:labels,id',
            'tax_id' => 'nullable|exists:taxes,id',
            'is_available' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();

        // Handle main image upload
        if ($request->hasFile('main_image')) {
            $data['main_image'] = $this->uploadImage($request->file('main_image'), 'products/main');
        }

        // Handle secondary images upload
        if ($request->hasFile('secondary_images')) {
            $secondaryImages = [];
            foreach ($request->file('secondary_images') as $image) {
                $secondaryImages[] = $this->uploadImage($image, 'products/secondary');
            }
            $data['secondary_images'] = $secondaryImages;
        }

        // Handle banner image upload
        if ($request->hasFile('banner_image')) {
            $data['banner_image'] = $this->uploadImage($request->file('banner_image'), 'products/banners');
        }

        $product = Product::create($data);
        $product->load(['category', 'label', 'tax']);

        // Add prices to response
        $responseData = $product->toArray();
        $responseData['prices'] = $product->prices;

        return response()->json([
            'success' => true,
            'message' => 'Product created successfully',
            'data' => $responseData
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product): JsonResponse
    {
        $product->load(['category', 'label', 'tax', 'warehouseProducts.warehouse']);

        // حساب إجمالي الكمية والكمية المتاحة
        $totalQuantity = $product->warehouseProducts->sum('quantity');
        $totalSoldUnits = $product->warehouseProducts->sum('sold_units');
        $totalAvailable = $totalQuantity - $totalSoldUnits;

        // تفاصيل المخازن
        $warehouseDetails = $product->warehouseProducts->map(function ($warehouseProduct) {
            return [
                'warehouse_id' => $warehouseProduct->warehouse_id,
                'warehouse_name' => $warehouseProduct->warehouse->name ?? 'غير محدد',
                'quantity' => $warehouseProduct->quantity,
                'sold_units' => $warehouseProduct->sold_units,
                'available_stock' => $warehouseProduct->quantity - $warehouseProduct->sold_units,
                'created_at' => $warehouseProduct->created_at->format('Y-m-d H:i'),
            ];
        });

        // تحديد حالة المخزون
        $stockStatus = $this->getStockStatusCode($totalAvailable);

        // إضافة البيانات للمنتج
        $productArray = $product->toArray();
        $productArray['warehouse_info'] = [
            'total_quantity' => $totalQuantity,
            'total_sold_units' => $totalSoldUnits,
            'total_available' => $totalAvailable,
            'warehouses_count' => $product->warehouseProducts->count(),
            'warehouse_details' => $warehouseDetails,
        ];

        // إضافة حالة المخزون
        $productArray['stock_status'] = $stockStatus;

        // Add prices to product array
        $productArray['prices'] = $product->prices;

        return response()->json([
            'success' => true,
            'data' => $productArray
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Product $product): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:products,name,' . $product->id,
            'sku' => 'required|string|max:100|unique:products,sku,' . $product->id,
            'description' => 'nullable|string',
            'weight' => 'nullable|string|max:255',
            'main_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'secondary_images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'banner_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'purchase_cost' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'price_usd' => 'required|numeric|min:0',
            'price_omr' => 'required|numeric|min:0',
            'price_bhd' => 'required|numeric|min:0',
            'price_kwd' => 'required|numeric|min:0',
            'price_qar' => 'required|numeric|min:0',
            'price_aed' => 'required|numeric|min:0',
            'price_sar' => 'required|numeric|min:0',
            'category_id' => 'required|exists:product_categories,id',
            'label_id' => 'nullable|exists:labels,id',
            'tax_id' => 'nullable|exists:taxes,id',
            'is_available' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();

        // Handle main image upload
        if ($request->hasFile('main_image')) {
            // Delete old image
            if ($product->main_image) {
                Storage::disk('public')->delete($product->main_image);
            }
            $data['main_image'] = $this->uploadImage($request->file('main_image'), 'products/main');
        }

        // Handle secondary images upload
        if ($request->hasFile('secondary_images')) {
            // Delete old images
            if ($product->secondary_images) {
                foreach ($product->secondary_images as $image) {
                    Storage::disk('public')->delete($image);
                }
            }
            $secondaryImages = [];
            foreach ($request->file('secondary_images') as $image) {
                $secondaryImages[] = $this->uploadImage($image, 'products/secondary');
            }
            $data['secondary_images'] = $secondaryImages;
        }

        // Handle banner image upload
        if ($request->hasFile('banner_image')) {
            // Delete old banner image
            if ($product->banner_image) {
                Storage::disk('public')->delete($product->banner_image);
            }
            $data['banner_image'] = $this->uploadImage($request->file('banner_image'), 'products/banners');
        }

        $product->update($data);
        $product->load(['category', 'label', 'tax']);

        // Add prices to response
        $responseData = $product->toArray();
        $responseData['prices'] = $product->prices;

        return response()->json([
            'success' => true,
            'message' => 'Product updated successfully',
            'data' => $responseData
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product): JsonResponse
    {
        // Delete images
        if ($product->main_image) {
            Storage::disk('public')->delete($product->main_image);
        }

        if ($product->secondary_images) {
            foreach ($product->secondary_images as $image) {
                Storage::disk('public')->delete($image);
            }
        }

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully'
        ]);
    }

    /**
     * Toggle product availability status
     */
    public function toggleAvailability(Product $product): JsonResponse
    {
        $product->update(['is_available' => !$product->is_available]);
        $product->load(['category', 'label', 'tax']);

        return response()->json([
            'success' => true,
            'message' => 'Product availability status updated successfully',
            'data' => $product
        ]);
    }

    /**
     * Get products by category
     */
    public function getByCategory($categoryId): JsonResponse
    {
        $products = Product::with(['category', 'label', 'tax'])
            ->where('category_id', $categoryId)
            ->where('is_available', true)
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $products
        ]);
    }

    /**
     * Get products by label
     */
    public function getByLabel($labelId): JsonResponse
    {
        $products = Product::with(['category', 'label', 'tax'])
            ->where('label_id', $labelId)
            ->where('is_available', true)
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $products
        ]);
    }

    /**
     * Calculate profit margin manually
     */
    public function calculateProfitMargin(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'purchase_cost' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $purchaseCost = $request->get('purchase_cost');
        $sellingPrice = $request->get('selling_price');

        if ($purchaseCost == 0) {
            return response()->json([
                'success' => false,
                'message' => 'Purchase cost cannot be zero'
            ], 422);
        }

        $profit = $sellingPrice - $purchaseCost;
        $profitMargin = ($profit / $purchaseCost) * 100;

        return response()->json([
            'success' => true,
            'data' => [
                'purchase_cost' => $purchaseCost,
                'selling_price' => $sellingPrice,
                'profit_amount' => round($profit, 2),
                'profit_margin_percentage' => round($profitMargin, 2)
            ]
        ]);
    }

    /**
     * Update product images only
     */
    public function updateImages(Request $request, Product $product): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'main_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'secondary_images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'banner_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'remove_main_image' => 'nullable|boolean',
            'remove_secondary_images' => 'nullable|boolean',
            'remove_banner_image' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = [];

        // Handle removing main image
        if ($request->boolean('remove_main_image')) {
            if ($product->main_image) {
                Storage::disk('public')->delete($product->main_image);
            }
            $data['main_image'] = null;
        }

        // Handle main image upload (replace existing)
        if ($request->hasFile('main_image')) {
            // Delete old image
            if ($product->main_image) {
                Storage::disk('public')->delete($product->main_image);
            }
            $data['main_image'] = $this->uploadImage($request->file('main_image'), 'products/main');
        }

        // Handle removing all secondary images
        if ($request->boolean('remove_secondary_images')) {
            if ($product->secondary_images) {
                foreach ($product->secondary_images as $image) {
                    Storage::disk('public')->delete($image);
                }
            }
            $data['secondary_images'] = [];
        }

        // Handle secondary images upload (replace existing)
        if ($request->hasFile('secondary_images')) {
            // Delete old images
            if ($product->secondary_images) {
                foreach ($product->secondary_images as $image) {
                    Storage::disk('public')->delete($image);
                }
            }
            $secondaryImages = [];
            foreach ($request->file('secondary_images') as $image) {
                $secondaryImages[] = $this->uploadImage($image, 'products/secondary');
            }
            $data['secondary_images'] = $secondaryImages;
        }

        // Handle removing banner image
        if ($request->boolean('remove_banner_image')) {
            if ($product->banner_image) {
                Storage::disk('public')->delete($product->banner_image);
            }
            $data['banner_image'] = null;
        }

        // Handle banner image upload (replace existing)
        if ($request->hasFile('banner_image')) {
            // Delete old banner image
            if ($product->banner_image) {
                Storage::disk('public')->delete($product->banner_image);
            }
            $data['banner_image'] = $this->uploadImage($request->file('banner_image'), 'products/banners');
        }

        // Update only if there are changes
        if (!empty($data)) {
            $product->update($data);
        }

        $product->load(['category', 'label', 'tax']);

        return response()->json([
            'success' => true,
            'message' => 'Product images updated successfully',
            'data' => $product
        ]);
    }

    /**
     * Upload image helper method
     */
    private function uploadImage($file, $directory): string
    {
        $fileName = Str::random(40) . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs($directory, $fileName, 'public');
        return $path;
    }

    /**
     * Add a single secondary image to product
     */
    public function addSecondaryImage(Request $request, Product $product): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $validator->errors()
            ], 422);
        }

        // Upload the new image
        $imagePath = $this->uploadImage($request->file('image'), 'products/secondary');

        // Get current secondary images array
        $secondaryImages = $product->secondary_images ?? [];
        
        // Add the new image to the array
        $secondaryImages[] = $imagePath;

        // Update the product
        $product->update(['secondary_images' => $secondaryImages]);
        $product->load(['category', 'label', 'tax']);

        return response()->json([
            'success' => true,
            'message' => 'تم إضافة الصورة بنجاح',
            'data' => [
                'product' => $product,
                'new_image_url' => asset('storage/' . $imagePath),
                'total_secondary_images' => count($secondaryImages)
            ]
        ]);
    }

    /**
     * Remove a specific secondary image from product
     */
    public function removeSecondaryImage(Request $request, Product $product): JsonResponse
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

        $imageToRemove = $request->get('image_path');
        
        // Get current secondary images array
        $secondaryImages = $product->secondary_images ?? [];

        // Find and remove the specified image
        $imageIndex = array_search($imageToRemove, $secondaryImages);
        
        if ($imageIndex === false) {
            return response()->json([
                'success' => false,
                'message' => 'الصورة المحددة غير موجودة'
            ], 404);
        }

        // Remove the image from filesystem
        if (Storage::disk('public')->exists($imageToRemove)) {
            Storage::disk('public')->delete($imageToRemove);
        }

        // Remove the image from the array
        unset($secondaryImages[$imageIndex]);
        
        // Reindex the array to maintain proper indexing
        $secondaryImages = array_values($secondaryImages);

        // Update the product
        $product->update(['secondary_images' => $secondaryImages]);
        $product->load(['category', 'label', 'tax']);

        return response()->json([
            'success' => true,
            'message' => 'تم حذف الصورة بنجاح',
            'data' => [
                'product' => $product,
                'removed_image' => $imageToRemove,
                'remaining_secondary_images' => count($secondaryImages)
            ]
        ]);
    }

    /**
     * Remove secondary image by index
     */
    public function removeSecondaryImageByIndex(Request $request, Product $product): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'image_index' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $validator->errors()
            ], 422);
        }

        $imageIndex = $request->get('image_index');
        
        // Get current secondary images array
        $secondaryImages = $product->secondary_images ?? [];

        // Check if the index exists
        if (!isset($secondaryImages[$imageIndex])) {
            return response()->json([
                'success' => false,
                'message' => 'فهرس الصورة المحدد غير موجود'
            ], 404);
        }

        $imageToRemove = $secondaryImages[$imageIndex];

        // Remove the image from filesystem
        if (Storage::disk('public')->exists($imageToRemove)) {
            Storage::disk('public')->delete($imageToRemove);
        }

        // Remove the image from the array
        unset($secondaryImages[$imageIndex]);
        
        // Reindex the array to maintain proper indexing
        $secondaryImages = array_values($secondaryImages);

        // Update the product
        $product->update(['secondary_images' => $secondaryImages]);
        $product->load(['category', 'label', 'tax']);

        return response()->json([
            'success' => true,
            'message' => 'تم حذف الصورة بنجاح',
            'data' => [
                'product' => $product,
                'removed_image' => $imageToRemove,
                'removed_index' => $imageIndex,
                'remaining_secondary_images' => count($secondaryImages)
            ]
        ]);
    }

    /**
     * Get all secondary images with their indexes
     */
    public function getSecondaryImages(Product $product): JsonResponse
    {
        $secondaryImages = $product->secondary_images ?? [];
        
        $imagesWithUrls = [];
        foreach ($secondaryImages as $index => $imagePath) {
            $imagesWithUrls[] = [
                'index' => $index,
                'path' => $imagePath,
                'url' => asset('storage/' . $imagePath)
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'secondary_images' => $imagesWithUrls,
                'total_count' => count($imagesWithUrls)
            ]
        ]);
    }

    /**
     * Admin: Get products with detailed warehouse information
     */
    public function getAdminProducts(Request $request): JsonResponse
    {
        $query = Product::with(['category', 'label', 'tax', 'warehouseProducts.warehouse']);

        // Filters
        if ($request->has('is_available')) {
            $query->where('is_available', $request->boolean('is_available'));
        }

        if ($request->has('category_id')) {
            $query->where('category_id', $request->get('category_id'));
        }

        if ($request->has('label_id')) {
            $query->where('label_id', $request->get('label_id'));
        }

        // Search
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // Advanced stock filters
        if ($request->has('stock_status')) {
            switch ($request->get('stock_status')) {
                case 'in_stock':
                    $query->whereHas('warehouseProducts', function ($q) {
                        $q->where('quantity', '>', 0);
                    });
                    break;
                case 'available':
                    $query->whereHas('warehouseProducts', function ($q) {
                        $q->whereRaw('quantity > sold_units');
                    });
                    break;
                case 'out_of_stock':
                    $query->whereDoesntHave('warehouseProducts', function ($q) {
                        $q->where('quantity', '>', 0);
                    });
                    break;
                case 'low_stock':
                    $query->whereHas('warehouseProducts', function ($q) {
                        $q->havingRaw('SUM(quantity - sold_units) <= ?', [10]);
                    });
                    break;
                case 'critical_stock':
                    $query->whereHas('warehouseProducts', function ($q) {
                        $q->havingRaw('SUM(quantity - sold_units) <= ?', [5]);
                    });
                    break;
            }
        }

        // Warehouse filter
        if ($request->has('warehouse_id')) {
            $query->whereHas('warehouseProducts', function ($q) use ($request) {
                $q->where('warehouse_id', $request->get('warehouse_id'));
            });
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        
        if ($sortBy === 'total_quantity') {
            // Sort by total quantity across all warehouses
            $query->withSum('warehouseProducts', 'quantity')
                  ->orderBy('warehouse_products_sum_quantity', $sortDirection);
        } elseif ($sortBy === 'total_available') {
            // Sort by total available quantity
            $query->withSum('warehouseProducts as available_sum', \DB::raw('quantity - sold_units'))
                  ->orderBy('available_sum', $sortDirection);
        } else {
            $query->orderBy($sortBy, $sortDirection);
        }

        // Pagination
        $perPage = $request->get('per_page', 100);
        $products = $query->paginate($perPage);

        // Transform products with warehouse info
        $products->getCollection()->transform(function ($product) {
            $totalQuantity = $product->warehouseProducts->sum('quantity');
            $totalSoldUnits = $product->warehouseProducts->sum('sold_units');
            $totalAvailable = $totalQuantity - $totalSoldUnits;

            // Warehouse details with additional metrics
            $warehouseDetails = $product->warehouseProducts->map(function ($warehouseProduct) {
                $availableStock = $warehouseProduct->quantity - $warehouseProduct->sold_units;
                $stockValue = $availableStock * $warehouseProduct->product->purchase_cost;
                $potentialProfit = $availableStock * $warehouseProduct->product->profit_amount;

                return [
                    'warehouse_id' => $warehouseProduct->warehouse_id,
                    'warehouse_name' => $warehouseProduct->warehouse->name ?? 'غير محدد',
                    'total_quantity' => $warehouseProduct->quantity,
                    'sold_units' => $warehouseProduct->sold_units,
                    'available_stock' => $availableStock,
                    'stock_value' => round($stockValue, 2),
                    'potential_profit' => round($potentialProfit, 2),
                    'stock_status' => $this->getStockStatus($availableStock),
                    'last_updated' => $warehouseProduct->updated_at->format('Y-m-d H:i'),
                ];
            });

            // Overall stock metrics
            $stockValue = $totalAvailable * $product->purchase_cost;
            $potentialProfit = $totalAvailable * $product->profit_amount;

            $productArray = $product->toArray();
            $productArray['warehouse_info'] = [
                'summary' => [
                    'total_quantity' => $totalQuantity,
                    'total_sold_units' => $totalSoldUnits,
                    'total_available' => $totalAvailable,
                    'warehouses_count' => $product->warehouseProducts->count(),
                    'total_stock_value' => round($stockValue, 2),
                    'total_potential_profit' => round($potentialProfit, 2),
                    'overall_stock_status' => $this->getStockStatus($totalAvailable),
                ],
                'warehouses' => $warehouseDetails,
            ];

            return $productArray;
        });

        // Calculate overall statistics
        $allProducts = $products->getCollection();
        $statistics = [
            'total_products' => $products->total(),
            'products_in_stock' => $allProducts->filter(function ($product) {
                return $product['warehouse_info']['summary']['total_available'] > 0;
            })->count(),
            'products_out_of_stock' => $allProducts->filter(function ($product) {
                return $product['warehouse_info']['summary']['total_available'] == 0;
            })->count(),
            'products_low_stock' => $allProducts->filter(function ($product) {
                return $product['warehouse_info']['summary']['total_available'] <= 10 && 
                       $product['warehouse_info']['summary']['total_available'] > 0;
            })->count(),
            'total_stock_value' => round($allProducts->sum(function ($product) {
                return $product['warehouse_info']['summary']['total_stock_value'];
            }), 2),
            'total_potential_profit' => round($allProducts->sum(function ($product) {
                return $product['warehouse_info']['summary']['total_potential_profit'];
            }), 2),
        ];

        return response()->json([
            'success' => true,
            'message' => 'تم جلب منتجات الإدارة مع معلومات المخازن بنجاح',
            'data' => $products,
            'statistics' => $statistics
        ]);
    }

    /**
     * Helper method to determine stock status
     */
    private function getStockStatus($availableQuantity): string
    {
        if ($availableQuantity == 0) {
            return 'نفذ المخزون';
        } elseif ($availableQuantity <= 5) {
            return 'مخزون حرج';
        } elseif ($availableQuantity <= 10) {
            return 'مخزون منخفض';
        } elseif ($availableQuantity <= 50) {
            return 'مخزون متوسط';
        } else {
            return 'مخزون جيد';
        }
    }

    /**
     * Get stock status code for API responses
     */
    private function getStockStatusCode($availableQuantity): string
    {
        if ($availableQuantity <= 0) {
            return 'out_of_stock';
        } elseif ($availableQuantity <= 10) {
            return 'low_stock';
        } else {
            return 'in_stock';
        }
    }

    /**
     * Display products with reviews for public access (no authentication required).
     */
    public function getProductsWithReviews(Request $request): JsonResponse
    {
        try {
            // Get products query
            $query = Product::with([
                'category', 
                'label', 
                'activeReviews', 
                'activeReviews.customer',
                'validDiscounts' => function($query) {
                    $query->where('is_active', true)
                          ->where(function($q) {
                              $q->where('timing_type', 'permanent')
                                ->orWhere(function($q) {
                                    $q->where('timing_type', 'scheduled')
                                      ->where('start_at', '<=', now())
                                      ->where('end_at', '>=', now());
                                });
                          });
                },
                'warehouseProducts.warehouse'
            ])
            ->withAvg('activeReviews', 'rating')
            ->withCount('activeReviews');

            // Apply filters to products
            if ($request->has('category_id')) {
                $query->where('product_category_id', $request->category_id);
            }

            if ($request->has('label_id')) {
                $query->where('label_id', $request->label_id);
            }

            // Price filters in different currencies
            if ($request->has('min_price')) {
                $currency = $request->get('currency', 'sar'); // Default to SAR if not specified
                $priceColumn = 'price_' . strtolower($currency);
                $query->where($priceColumn, '>=', $request->min_price);
            }

            if ($request->has('max_price')) {
                $currency = $request->get('currency', 'sar'); // Default to SAR if not specified
                $priceColumn = 'price_' . strtolower($currency);
                $query->where($priceColumn, '<=', $request->max_price);
            }

            if ($request->has('min_rating')) {
                $query->having('active_reviews_avg_rating', '>=', $request->min_rating);
            }

            // Get products
            $products = $query->paginate($request->per_page ?? 100);

            // Transform products to include prices in all currencies and discount info
            $transformedProducts = $products->map(function ($product) {
                $originalProduct = $product->toArray();
                $originalProduct['prices'] = $product->prices;

                // Calculate best discount
                $bestDiscount = null;
                $maxDiscountAmount = 0;

                foreach ($product->validDiscounts as $discount) {
                    $discountAmount = 0;
                    if ($discount->discount_type === 'percentage') {
                        $discountAmount = ($product->selling_price * $discount->discount_value) / 100;
                    } else {
                        $discountAmount = $discount->discount_value;
                    }

                    if ($discountAmount > $maxDiscountAmount) {
                        $maxDiscountAmount = $discountAmount;
                        $bestDiscount = $discount;
                    }
                }

                // Add discount information
                $originalProduct['discount_details'] = null;
                if ($bestDiscount) {
                    // Calculate discount for each currency
                    foreach ($originalProduct['prices'] as $currency => &$priceInfo) {
                        $discountAmount = 0;
                        if ($bestDiscount->discount_type === 'percentage') {
                            $discountAmount = ($priceInfo['price'] * $bestDiscount->discount_value) / 100;
                        } else {
                            // Fixed discount: same value for all currencies
                            $discountAmount = $bestDiscount->discount_value;
                        }

                        $priceInfo['discount_amount'] = round($discountAmount, 2);
                        $priceInfo['final_price'] = round($priceInfo['price'] - $discountAmount, 2);
                    }

                    $originalProduct['discount_details'] = [
                        'id' => $bestDiscount->id,
                        'name' => $bestDiscount->name,
                        'type' => $bestDiscount->discount_type,
                        'value' => $bestDiscount->discount_value,
                        'timing_type' => $bestDiscount->timing_type,
                        'start_at' => $bestDiscount->timing_type === 'scheduled' ? $bestDiscount->start_at->format('Y-m-d H:i:s') : null,
                        'end_at' => $bestDiscount->timing_type === 'scheduled' ? $bestDiscount->end_at->format('Y-m-d H:i:s') : null,
                        'formatted_discount' => $bestDiscount->discount_type === 'percentage' 
                            ? $bestDiscount->discount_value . '%'
                            : number_format($bestDiscount->discount_value, 2) . ' ج.م'
                    ];
                }

                // حساب إجمالي الكمية والكمية المتاحة للمراجعات
                $totalQuantity = $product->warehouseProducts->sum('quantity');
                $totalSoldUnits = $product->warehouseProducts->sum('sold_units');
                $totalAvailable = $totalQuantity - $totalSoldUnits;

                // إضافة معلومات المخزون
                $originalProduct['warehouse_info'] = [
                    'total_quantity' => $totalQuantity,
                    'total_sold_units' => $totalSoldUnits,
                    'total_available' => $totalAvailable,
                    'warehouses_count' => $product->warehouseProducts->count(),
                ];

                // إضافة حالة المخزون
                $originalProduct['stock_status'] = $this->getStockStatusCode($totalAvailable);

                return $originalProduct;
            });

            // Update the products collection with transformed data
            $products->setCollection(collect($transformedProducts));

            // Get all active packages with discounts
            $packagesQuery = Package::with([
                    'products',
                    'activeReviews',
                    'activeReviews.customer',
                    'category',
                    'validDiscounts' => function($query) {
                        $query->where('is_active', true)
                              ->where(function($q) {
                                  $q->where('timing_type', 'permanent')
                                    ->orWhere(function($q) {
                                        $q->where('timing_type', 'scheduled')
                                          ->where('start_at', '<=', now())
                                          ->where('end_at', '>=', now());
                                    });
                              });
                    }
                ])
                ->withAvg('activeReviews', 'rating')
                ->withCount('activeReviews')
                ->where('is_active', true);

            // Optional filters for packages
            if ($request->has('category_id')) {
                $packagesQuery->where(function($query) use ($request) {
                    $query->where('product_category_id', $request->category_id)
                          ->orWhereHas('products', function($q) use ($request) {
                              $q->where('product_category_id', $request->category_id);
                          });
                });
            }

            $packages = $packagesQuery->get();

            // Transform packages to include prices and discount info
            $packages->transform(function ($package) {
                $packageArray = $package->toArray();
                $packageArray['prices'] = $package->prices;

                // Calculate best discount for package (same logic as products)
                $bestDiscount = null;
                $maxDiscountAmount = 0;

                foreach ($package->validDiscounts as $discount) {
                    $discountAmount = 0;
                    if ($discount->discount_type === 'percentage') {
                        $discountAmount = ($package->total_price * $discount->discount_value) / 100;
                    } else {
                        $discountAmount = $discount->discount_value;
                    }

                    if ($discountAmount > $maxDiscountAmount) {
                        $maxDiscountAmount = $discountAmount;
                        $bestDiscount = $discount;
                    }
                }

                // Add discount information for packages
                $packageArray['discount_details'] = null;
                if ($bestDiscount) {
                    // Calculate discount for each currency
                    foreach ($packageArray['prices'] as $currency => &$priceInfo) {
                        $discountAmount = 0;
                        if ($bestDiscount->discount_type === 'percentage') {
                            $discountAmount = ($priceInfo['price'] * $bestDiscount->discount_value) / 100;
                        } else {
                            // Fixed discount: same value for all currencies
                            $discountAmount = $bestDiscount->discount_value;
                        }

                        $priceInfo['discount_amount'] = round($discountAmount, 2);
                        $priceInfo['final_price'] = round($priceInfo['price'] - $discountAmount, 2);
                    }

                    $packageArray['discount_details'] = [
                        'id' => $bestDiscount->id,
                        'name' => $bestDiscount->name,
                        'type' => $bestDiscount->discount_type,
                        'value' => $bestDiscount->discount_value,
                        'timing_type' => $bestDiscount->timing_type,
                        'start_at' => $bestDiscount->timing_type === 'scheduled' ? $bestDiscount->start_at->format('Y-m-d H:i:s') : null,
                        'end_at' => $bestDiscount->timing_type === 'scheduled' ? $bestDiscount->end_at->format('Y-m-d H:i:s') : null,
                        'formatted_discount' => $bestDiscount->discount_type === 'percentage' 
                            ? $bestDiscount->discount_value . '%'
                            : number_format($bestDiscount->discount_value, 2) . ' ر.س'
                    ];
                }

                return $packageArray;
            });

            return response()->json([
                'status' => true,
                'message' => 'تم جلب المنتجات والتقييمات بنجاح',
                'data' => [
                    'products' => $products,
                    'packages' => $packages
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب المنتجات والتقييمات',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function withReviews(Request $request)
    {
        try {
            // Get products query
            $query = Product::with(['category', 'label', 'activeReviews', 'activeReviews.customer'])
                ->withAvg('activeReviews', 'rating')
                ->withCount('activeReviews');

            // Apply filters to products
            if ($request->has('category_id')) {
                $query->where('product_category_id', $request->category_id);
            }

            if ($request->has('label_id')) {
                $query->where('label_id', $request->label_id);
            }

            // Price filters in different currencies
            if ($request->has('min_price')) {
                $currency = $request->get('currency', 'sar'); // Default to SAR if not specified
                $priceColumn = 'price_' . strtolower($currency);
                $query->where($priceColumn, '>=', $request->min_price);
            }

            if ($request->has('max_price')) {
                $currency = $request->get('currency', 'sar'); // Default to SAR if not specified
                $priceColumn = 'price_' . strtolower($currency);
                $query->where($priceColumn, '<=', $request->max_price);
            }

            if ($request->has('min_rating')) {
                $query->having('active_reviews_avg_rating', '>=', $request->min_rating);
            }

            if ($request->has('in_stock')) {
                $query->whereHas('warehouseProducts', function($q) {
                    $q->whereRaw('quantity > sold_units');
                });
            }

            if ($request->has('has_discount')) {
                $query->whereNotNull('discount_price');
            }

            // Get products
            $products = $query->paginate($request->per_page ?? 100);

            // Transform products to include prices in all currencies
            $products->getCollection()->transform(function ($product) {
                $productArray = $product->toArray();
                $productArray['prices'] = $product->prices;
                
                // Add discount information if available
                if (isset($productArray['discount_details'])) {
                    foreach ($product->prices as $currency => $priceInfo) {
                        $discountAmount = 0;
                        if ($productArray['discount_details']['type'] === 'percentage') {
                            $discountAmount = ($priceInfo['price'] * $productArray['discount_details']['value']) / 100;
                        } else {
                            // Fixed discount: same value for all currencies
                            $discountAmount = $productArray['discount_details']['value'];
                        }
                        
                        $productArray['prices'][$currency]['discount_amount'] = round($discountAmount, 2);
                        $productArray['prices'][$currency]['final_price'] = round($priceInfo['price'] - $discountAmount, 2);
                    }
                }
                
                return $productArray;
            });

            // Get all active packages with discounts
            $packagesQuery = Package::with([
                    'products',
                    'activeReviews',
                    'activeReviews.customer',
                    'category',
                    'validDiscounts' => function($query) {
                        $query->where('is_active', true)
                              ->where(function($q) {
                                  $q->where('timing_type', 'permanent')
                                    ->orWhere(function($q) {
                                        $q->where('timing_type', 'scheduled')
                                          ->where('start_at', '<=', now())
                                          ->where('end_at', '>=', now());
                                    });
                              });
                    }
                ])
                ->withAvg('activeReviews', 'rating')
                ->withCount('activeReviews')
                ->where('is_active', true);

            // Optional filters for packages
            if ($request->has('category_id')) {
                $packagesQuery->where(function($query) use ($request) {
                    $query->where('product_category_id', $request->category_id)
                          ->orWhereHas('products', function($q) use ($request) {
                              $q->where('product_category_id', $request->category_id);
                          });
                });
            }

            $packages = $packagesQuery->get();

            // Transform packages to include prices and discount info
            $packages->transform(function ($package) {
                $packageArray = $package->toArray();
                $packageArray['prices'] = $package->prices;

                // Calculate best discount for package (same logic as products)
                $bestDiscount = null;
                $maxDiscountAmount = 0;

                foreach ($package->validDiscounts as $discount) {
                    $discountAmount = 0;
                    if ($discount->discount_type === 'percentage') {
                        $discountAmount = ($package->total_price * $discount->discount_value) / 100;
                    } else {
                        $discountAmount = $discount->discount_value;
                    }

                    if ($discountAmount > $maxDiscountAmount) {
                        $maxDiscountAmount = $discountAmount;
                        $bestDiscount = $discount;
                    }
                }

                // Add discount information for packages
                $packageArray['discount_details'] = null;
                if ($bestDiscount) {
                    // Calculate discount for each currency
                    foreach ($packageArray['prices'] as $currency => &$priceInfo) {
                        $discountAmount = 0;
                        if ($bestDiscount->discount_type === 'percentage') {
                            $discountAmount = ($priceInfo['price'] * $bestDiscount->discount_value) / 100;
                        } else {
                            // Fixed discount: same value for all currencies
                            $discountAmount = $bestDiscount->discount_value;
                        }

                        $priceInfo['discount_amount'] = round($discountAmount, 2);
                        $priceInfo['final_price'] = round($priceInfo['price'] - $discountAmount, 2);
                    }

                    $packageArray['discount_details'] = [
                        'id' => $bestDiscount->id,
                        'name' => $bestDiscount->name,
                        'type' => $bestDiscount->discount_type,
                        'value' => $bestDiscount->discount_value,
                        'timing_type' => $bestDiscount->timing_type,
                        'start_at' => $bestDiscount->timing_type === 'scheduled' ? $bestDiscount->start_at->format('Y-m-d H:i:s') : null,
                        'end_at' => $bestDiscount->timing_type === 'scheduled' ? $bestDiscount->end_at->format('Y-m-d H:i:s') : null,
                        'formatted_discount' => $bestDiscount->discount_type === 'percentage' 
                            ? $bestDiscount->discount_value . '%'
                            : number_format($bestDiscount->discount_value, 2) . ' ر.س'
                    ];
                }

                return $packageArray;
            });

            return response()->json([
                'status' => true,
                'message' => 'تم جلب المنتجات والتقييمات بنجاح',
                'data' => [
                    'products' => $products,
                    'packages' => $packages
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب المنتجات والتقييمات',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper method to convert discount amount between currencies
     * You'll need to implement actual conversion rates
     */
    private function convertDiscount($amount, $fromCurrency, $toCurrency): float
    {
        // Example conversion rates (you should implement actual rates)
        $rates = [
            'sar' => [
                'usd' => 0.27,
                'omr' => 0.10,
                'bhd' => 0.10,
                'kwd' => 0.082,
                'qar' => 0.97,
                'aed' => 0.98,
                'sar' => 1.0
            ]
        ];

        if ($fromCurrency === $toCurrency) {
            return $amount;
        }

        return $amount * ($rates[$fromCurrency][$toCurrency] ?? 1);
    }
} 