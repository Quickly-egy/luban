<?php

namespace App\Http\Controllers;

use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class ProductCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        try {
            $categories = ProductCategory::orderBy('created_at', 'desc')->get();
            
            return response()->json([
                'success' => true,
                'data' => $categories,
                'message' => 'تم جلب فئات المنتجات بنجاح'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب فئات المنتجات',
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
                'name' => 'required|string|max:255',
                'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            ], [
                'name.required' => 'اسم الفئة مطلوب',
                'name.string' => 'اسم الفئة يجب أن يكون نص',
                'name.max' => 'اسم الفئة يجب ألا يزيد عن 255 حرف',
                'image.image' => 'يجب أن يكون الملف صورة',
                'image.mimes' => 'يجب أن تكون الصورة من نوع: jpeg, png, jpg, gif',
                'image.max' => 'حجم الصورة يجب ألا يزيد عن 2 ميجابايت',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            $data = $request->only(['name']);

            // Handle image upload
            if ($request->hasFile('image')) {
                $image = $request->file('image');
                $imagePath = $image->store('product-categories', 'public');
                $data['image'] = $imagePath;
            }

            $category = ProductCategory::create($data);

            return response()->json([
                'success' => true,
                'data' => $category,
                'message' => 'تم إنشاء فئة المنتج بنجاح'
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إنشاء فئة المنتج',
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
            $category = ProductCategory::find($id);

            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'فئة المنتج غير موجودة'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $category,
                'message' => 'تم جلب فئة المنتج بنجاح'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب فئة المنتج',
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
            $category = ProductCategory::find($id);

            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'فئة المنتج غير موجودة'
                ], 404);
            }

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            ], [
                'name.required' => 'اسم الفئة مطلوب',
                'name.string' => 'اسم الفئة يجب أن يكون نص',
                'name.max' => 'اسم الفئة يجب ألا يزيد عن 255 حرف',
                'image.image' => 'يجب أن يكون الملف صورة',
                'image.mimes' => 'يجب أن تكون الصورة من نوع: jpeg, png, jpg, gif',
                'image.max' => 'حجم الصورة يجب ألا يزيد عن 2 ميجابايت',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            $data = $request->only(['name']);

            // Handle image upload
            if ($request->hasFile('image')) {
                // Delete old image if exists
                if ($category->image && Storage::disk('public')->exists($category->image)) {
                    Storage::disk('public')->delete($category->image);
                }

                $image = $request->file('image');
                $imagePath = $image->store('product-categories', 'public');
                $data['image'] = $imagePath;
            }

            $category->update($data);

            return response()->json([
                'success' => true,
                'data' => $category,
                'message' => 'تم تحديث فئة المنتج بنجاح'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث فئة المنتج',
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
            $category = ProductCategory::find($id);

            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'فئة المنتج غير موجودة'
                ], 404);
            }

            // Check if category has products
            if ($category->products()->count() > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن حذف الفئة لأنها تحتوي على منتجات'
                ], 400);
            }

            // Delete image if exists
            if ($category->image && Storage::disk('public')->exists($category->image)) {
                Storage::disk('public')->delete($category->image);
            }

            $category->delete();

            return response()->json([
                'success' => true,
                'message' => 'تم حذف فئة المنتج بنجاح'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف فئة المنتج',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get categories with products details
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getCategoriesWithProducts(Request $request)
    {
        try {
            $query = ProductCategory::with(['products.label', 'products.tax', 'products.warehouseProducts.warehouse']);
            
            // Filter: include only categories with products
            if ($request->has('only_with_products') && $request->boolean('only_with_products')) {
                $query->has('products');
            }
            
            // Filter: include only available products
            $includeOnlyAvailable = $request->has('only_available') ? $request->boolean('only_available') : false;
            
            if ($includeOnlyAvailable) {
                $query->with(['availableProducts.label', 'availableProducts.tax', 'availableProducts.warehouseProducts.warehouse']);
            }

            // Sort categories
            $sortBy = $request->get('sort_by', 'name');
            $sortDirection = $request->get('sort_direction', 'asc');
            
            if (in_array($sortBy, ['name', 'created_at', 'products_count'])) {
                if ($sortBy === 'products_count') {
                    $query->withCount('products')->orderBy('products_count', $sortDirection);
                } else {
                    $query->orderBy($sortBy, $sortDirection);
                }
            }

            $categories = $query->get();

            // Transform data to include products details
            $transformedCategories = $categories->map(function ($category) use ($includeOnlyAvailable) {
                $products = $includeOnlyAvailable ? $category->availableProducts : $category->products;
                
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'image_url' => $category->image_url,
                    'created_at' => $category->created_at,
                    'updated_at' => $category->updated_at,
                    'products_count' => $products->count(),
                    'available_products_count' => $category->availableProducts->count(),
                    'products_summary' => [
                        'total_products' => $products->count(),
                        'total_purchase_value' => $products->sum(function($product) {
                            return $product->purchase_cost * $product->warehouseProducts->sum('quantity');
                        }),
                        'total_selling_value' => $products->sum(function($product) {
                            return $product->selling_price * $product->warehouseProducts->sum('quantity');
                        }),
                        'total_warehouse_quantity' => $products->sum(function($product) {
                            return $product->warehouseProducts->sum('quantity');
                        }),
                        'average_profit_margin' => $products->count() > 0 ? $products->avg('profit_margin') : 0,
                    ],
                    'products' => $products->map(function ($product) {
                        $totalQuantity = $product->warehouseProducts->sum('quantity');
                        $totalSoldUnits = $product->warehouseProducts->sum('sold_units');
                        $totalAvailable = $totalQuantity - $totalSoldUnits;
                        
                        return [
                            'id' => $product->id,
                            'name' => $product->name,
                            'sku' => $product->sku,
                            'description' => $product->description,
                            'purchase_cost' => $product->purchase_cost,
                            'selling_price' => $product->selling_price,
                            'profit_margin' => $product->profit_margin,
                            'profit_amount' => $product->selling_price - $product->purchase_cost,
                            'is_available' => $product->is_available,
                            'main_image_url' => $product->main_image_url,
                            'secondary_image_urls' => $product->secondary_image_urls,
                            'total_warehouse_quantity' => $totalQuantity,
                            'total_available_quantity' => $totalAvailable,
                            'total_sold_units' => $totalSoldUnits,
                            'stock_value' => $product->purchase_cost * $totalQuantity,
                            'potential_revenue' => $product->selling_price * $totalAvailable,
                            'stock_status' => $this->getStockStatus($totalAvailable),
                            'label' => $product->label ? [
                                'id' => $product->label->id,
                                'name' => $product->label->name,
                                'color' => $product->label->color,
                            ] : null,
                            'tax' => $product->tax ? [
                                'id' => $product->tax->id,
                                'name' => $product->tax->name,
                                'rate' => $product->tax->rate,
                            ] : null,
                            'warehouse_details' => $product->warehouseProducts->map(function ($warehouseProduct) {
                                return [
                                    'warehouse_id' => $warehouseProduct->warehouse_id,
                                    'warehouse_name' => $warehouseProduct->warehouse->name ?? 'غير محدد',
                                    'quantity' => $warehouseProduct->quantity,
                                    'sold_units' => $warehouseProduct->sold_units,
                                    'available_quantity' => $warehouseProduct->quantity - $warehouseProduct->sold_units,
                                ];
                            }),
                            'created_at' => $product->created_at,
                            'updated_at' => $product->updated_at,
                        ];
                    })
                ];
            });

            // Calculate overall statistics
            $statistics = [
                'total_categories' => $categories->count(),
                'categories_with_products' => $categories->filter(function($cat) { return $cat->products->count() > 0; })->count(),
                'total_products' => $categories->sum(function($cat) { return $cat->products->count(); }),
                'total_available_products' => $categories->sum(function($cat) { return $cat->availableProducts->count(); }),
                'total_stock_value' => $categories->sum(function($cat) {
                    return $cat->products->sum(function($product) {
                        return $product->purchase_cost * $product->warehouseProducts->sum('quantity');
                    });
                }),
                'total_potential_revenue' => $categories->sum(function($cat) {
                    return $cat->products->sum(function($product) {
                        $available = $product->warehouseProducts->sum('quantity') - $product->warehouseProducts->sum('sold_units');
                        return $product->selling_price * $available;
                    });
                }),
            ];

            return response()->json([
                'success' => true,
                'message' => 'تم جلب فئات المنتجات مع التفاصيل بنجاح',
                'data' => $transformedCategories,
                'statistics' => $statistics,
                'filters_applied' => [
                    'only_with_products' => $request->boolean('only_with_products'),
                    'only_available' => $includeOnlyAvailable,
                    'sort_by' => $sortBy,
                    'sort_direction' => $sortDirection,
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب فئات المنتجات',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get stock status based on available quantity
     *
     * @param int $availableQuantity
     * @return string
     */
    private function getStockStatus($availableQuantity)
    {
        if ($availableQuantity <= 0) {
            return 'نفد المخزون';
        } elseif ($availableQuantity <= 10) {
            return 'مخزون منخفض';
        } elseif ($availableQuantity <= 50) {
            return 'مخزون متوسط';
        } else {
            return 'مخزون ممتاز';
        }
    }

    /**
     * Get categories with products that have available stock (Public API - No authentication required)
     * يجلب فقط الكاتيجوري التي تحتوي على منتجات لها استوك متاح
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getPublicCategoriesWithStock(Request $request)
    {
        try {
            // جلب الكاتيجوري مع المنتجات المتاحة التي لها استوك
            $query = ProductCategory::with([
                'products' => function($query) {
                    $query->where('is_available', true)
                          ->whereHas('warehouseProducts', function($q) {
                              $q->whereRaw('quantity > sold_units'); // فقط المنتجات التي لها استوك متاح
                          })
                          ->with(['warehouseProducts' => function($q) {
                              $q->whereRaw('quantity > sold_units');
                          }]);
                }
            ]);

            // فقط الكاتيجوري التي تحتوي على منتجات متاحة مع استوك
            $query->whereHas('products', function($productQuery) {
                $productQuery->where('is_available', true)
                           ->whereHas('warehouseProducts', function($warehouseQuery) {
                               $warehouseQuery->whereRaw('quantity > sold_units');
                           });
            });

            // ترتيب حسب الاسم
            $query->orderBy('name', 'asc');

            $categories = $query->get();

            // تحويل البيانات لتكون مناسبة للعرض العام
            $transformedCategories = $categories->map(function ($category) {
                // فقط المنتجات المتاحة مع استوك
                $availableProducts = $category->products->filter(function($product) {
                    $totalAvailable = $product->warehouseProducts->sum(function($wp) {
                        return $wp->quantity - $wp->sold_units;
                    });
                    return $totalAvailable > 0;
                });

                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'image_url' => $category->image_url,
                    'products_count' => $availableProducts->count(),
                    'products' => $availableProducts->map(function ($product) {
                        $totalAvailable = $product->warehouseProducts->sum(function($wp) {
                            return $wp->quantity - $wp->sold_units;
                        });

                        return [
                            'id' => $product->id,
                            'name' => $product->name,
                            'sku' => $product->sku,
                            'description' => $product->description,
                            'selling_price' => $product->selling_price,
                            'main_image_url' => $product->main_image_url,
                            'secondary_image_urls' => $product->secondary_image_urls,
                            'available_quantity' => $totalAvailable,
                            'stock_status' => $this->getStockStatus($totalAvailable),
                            'is_available' => true,
                            'profit_margin' => $product->formatted_profit_margin,
                        ];
                    })->values() // إعادة ترقيم المصفوفة
                ];
            })->filter(function($category) {
                // التأكد من أن الكاتيجوري تحتوي على منتجات متاحة فعلاً
                return $category['products_count'] > 0;
            })->values(); // إعادة ترقيم المصفوفة

            // إحصائيات عامة
            $statistics = [
                'total_categories' => $transformedCategories->count(),
                'total_available_products' => $transformedCategories->sum('products_count'),
                'categories_list' => $transformedCategories->pluck('name')->toArray()
            ];

            return response()->json([
                'success' => true,
                'message' => 'تم جلب فئات المنتجات المتاحة بنجاح',
                'data' => $transformedCategories,
                'statistics' => $statistics
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب فئات المنتجات',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
