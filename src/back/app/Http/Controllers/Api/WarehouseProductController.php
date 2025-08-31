<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use App\Models\Product;
use App\Models\WarehouseProduct;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class WarehouseProductController extends Controller
{
    /**
     * إضافة منتج إلى مخزن معين
     */
    public function addProductToWarehouse(Request $request, $warehouseId): JsonResponse
    {
        try {
            $request->validate([
                'product_id' => 'required|exists:products,id',
                'quantity' => 'required|integer|min:1',
            ]);

            // التحقق من وجود المخزن
            $warehouse = Warehouse::findOrFail($warehouseId);

            // التحقق من وجود المنتج في المخزن
            $warehouseProduct = WarehouseProduct::where('warehouse_id', $warehouseId)
                                               ->where('product_id', $request->product_id)
                                               ->first();

            if ($warehouseProduct) {
                // إذا كان المنتج موجود، زيادة الكمية
                $warehouseProduct->quantity += $request->quantity;
                $warehouseProduct->save();
                
                $message = 'تم تحديث كمية المنتج في المخزن بنجاح';
            } else {
                // إذا لم يكن موجود، إضافة جديدة
                $warehouseProduct = WarehouseProduct::create([
                    'warehouse_id' => $warehouseId,
                    'product_id' => $request->product_id,
                    'quantity' => $request->quantity,
                    'sold_units' => 0,
                ]);
                
                $message = 'تم إضافة المنتج إلى المخزن بنجاح';
            }

            // جلب البيانات مع العلاقات
            $warehouseProduct->load(['warehouse', 'product.category']);

            return response()->json([
                'status' => 'success',
                'message' => $message,
                'data' => [
                    'id' => $warehouseProduct->id,
                    'warehouse' => [
                        'id' => $warehouseProduct->warehouse->id,
                        'name' => $warehouseProduct->warehouse->name,
                    ],
                    'product' => [
                        'id' => $warehouseProduct->product->id,
                        'name' => $warehouseProduct->product->name,
                        'sku' => $warehouseProduct->product->sku,
                    ],
                    'quantity' => $warehouseProduct->quantity,
                    'available_stock' => $warehouseProduct->available_stock,
                    'total_value' => $warehouseProduct->total_value,
                    'total_profit' => $warehouseProduct->total_profit,
                    'created_at' => $warehouseProduct->created_at->format('Y-m-d H:i'),
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في إضافة المنتج إلى المخزن: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * عرض منتجات مخزن معين
     */
    public function getWarehouseProducts($warehouseId): JsonResponse
    {
        try {
            \Log::info('Fetching products for warehouse: ' . $warehouseId);
            
            // التحقق من وجود المخزن مع تحميل العلاقات مسبقاً
            $warehouse = Warehouse::where('id', $warehouseId)->first();
            
            if (!$warehouse) {
                \Log::warning('Warehouse not found: ' . $warehouseId);
                return response()->json([
                    'status' => 'error',
                    'message' => 'المخزن غير موجود',
                    'warehouse_id' => $warehouseId
                ], 404);
            }

            // جلب منتجات المخزن مع العلاقات
            $products = WarehouseProduct::with(['product.category', 'product.label'])
                ->where('warehouse_id', $warehouseId)
                ->get();

            if ($products->isEmpty()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'لا توجد منتجات في هذا المخزن',
                    'data' => [
                        'warehouse' => [
                            'id' => $warehouse->id,
                            'name' => $warehouse->name,
                            'location' => $warehouse->location,
                        ],
                        'products' => [],
                    ]
                ]);
            }

            $productsData = $products->map(function ($warehouseProduct) {
                $product = $warehouseProduct->product;
                
                if (!$product) {
                    \Log::warning('Product not found for warehouse_product: ' . $warehouseProduct->id);
                    return null;
                }

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'category' => $product->category ? [
                        'id' => $product->category->id,
                        'name' => $product->category->name
                    ] : null,
                    'label' => $product->label ? [
                        'id' => $product->label->id,
                        'name' => $product->label->name
                    ] : null,
                    'quantity' => $warehouseProduct->quantity,
                    'sold_units' => $warehouseProduct->sold_units,
                    'available_stock' => $warehouseProduct->available_stock,
                    'purchase_cost' => $product->purchase_cost,
                    'selling_price' => $product->selling_price,
                    'prices' => [
                        'usd' => $product->price_usd,
                        'omr' => $product->price_omr,
                        'bhd' => $product->price_bhd,
                        'kwd' => $product->price_kwd,
                        'qar' => $product->price_qar,
                        'aed' => $product->price_aed,
                        'sar' => $product->price_sar
                    ],
                    'main_image' => $product->main_image_url,
                    'is_available' => $product->is_available
                ];
            })->filter()->values()->toArray();

            return response()->json([
                'status' => 'success',
                'message' => 'تم جلب منتجات المخزن بنجاح',
                'data' => [
                    'warehouse' => [
                        'id' => $warehouse->id,
                        'name' => $warehouse->name,
                        'location' => $warehouse->location,
                    ],
                    'products' => $productsData
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Error in getWarehouseProducts: ' . $e->getMessage());
            \Log::error('Warehouse ID: ' . $warehouseId);
            \Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في جلب منتجات المخزن',
                'debug_message' => $e->getMessage(),
                'warehouse_id' => $warehouseId
            ], 500);
        }
    }

    /**
     * تحديث كمية منتج في المخزن
     */
    public function updateProductQuantity(Request $request, $warehouseId, $productId): JsonResponse
    {
        try {
            $request->validate([
                'quantity' => 'required|integer|min:0',
            ]);

            $warehouseProduct = WarehouseProduct::where('warehouse_id', $warehouseId)
                                               ->where('product_id', $productId)
                                               ->firstOrFail();

            $oldQuantity = $warehouseProduct->quantity;
            $warehouseProduct->quantity = $request->quantity;
            $warehouseProduct->save();

            // جلب البيانات مع العلاقات
            $warehouseProduct->load(['warehouse', 'product.category']);

            return response()->json([
                'status' => 'success',
                'message' => 'تم تحديث كمية المنتج بنجاح',
                'data' => [
                    'id' => $warehouseProduct->id,
                    'old_quantity' => $oldQuantity,
                    'new_quantity' => $warehouseProduct->quantity,
                    'difference' => $warehouseProduct->quantity - $oldQuantity,
                    'available_stock' => $warehouseProduct->available_stock,
                    'total_value' => $warehouseProduct->total_value,
                    'total_profit' => $warehouseProduct->total_profit,
                    'updated_at' => $warehouseProduct->updated_at->format('Y-m-d H:i'),
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في تحديث كمية المنتج: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * حذف منتج من المخزن
     */
    public function removeProductFromWarehouse($warehouseId, $productId): JsonResponse
    {
        try {
            $warehouseProduct = WarehouseProduct::where('warehouse_id', $warehouseId)
                                               ->where('product_id', $productId)
                                               ->firstOrFail();

            $productName = $warehouseProduct->product->name;
            $warehouseName = $warehouseProduct->warehouse->name;
            
            $warehouseProduct->delete();

            return response()->json([
                'status' => 'success',
                'message' => "تم حذف المنتج '{$productName}' من المخزن '{$warehouseName}' بنجاح",
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في حذف المنتج من المخزن: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * البحث في منتجات المخزن
     */
    public function searchWarehouseProducts($warehouseId, Request $request): JsonResponse
    {
        try {
            $warehouse = Warehouse::findOrFail($warehouseId);

            $query = WarehouseProduct::with(['product.category'])
                                   ->forWarehouse($warehouseId);

            // البحث بالاسم أو SKU
            if ($request->filled('search')) {
                $search = $request->search;
                $query->whereHas('product', function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%')
                      ->orWhere('sku', 'like', '%' . $search . '%');
                });
            }

            // فلترة حسب الكاتيجوري
            if ($request->filled('category_id')) {
                $query->whereHas('product', function ($q) use ($request) {
                    $q->where('category_id', $request->category_id);
                });
            }

            // فلترة حسب المخزون
            if ($request->filled('stock_status')) {
                switch ($request->stock_status) {
                    case 'in_stock':
                        $query->inStock();
                        break;
                    case 'available':
                        $query->available();
                        break;
                    case 'out_of_stock':
                        $query->where('quantity', 0);
                        break;
                }
            }

            $products = $query->paginate($request->input('per_page', 15));

            $productsData = $products->getCollection()->map(function ($item) {
                return [
                    'id' => $item->product->id,
                    'name' => $item->product->name,
                    'category' => [
                        'id' => $item->product->category->id ?? null,
                        'name' => $item->product->category->name ?? 'غير محدد',
                    ],
                    'quantity' => $item->quantity,
                    'total_value' => round($item->total_value, 2),
                    'total_profit' => round($item->total_profit, 2),
                    'sold_units' => $item->sold_units,
                    'available_stock' => $item->available_stock,
                    'sku' => $item->product->sku,
                    'purchase_cost' => $item->product->purchase_cost,
                    'selling_price' => $item->product->selling_price,
                    'main_image_url' => $item->product->main_image_url,
                ];
            });

            return response()->json([
                'status' => 'success',
                'message' => 'تم البحث في منتجات المخزن بنجاح',
                'data' => $productsData,
                'pagination' => [
                    'current_page' => $products->currentPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                    'last_page' => $products->lastPage(),
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في البحث: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * جلب تفاصيل منتج واحد في المخزن
     */
    public function getWarehouseProductDetails($warehouseId, $productId): JsonResponse
    {
        try {
            $warehouseProduct = WarehouseProduct::with(['warehouse', 'product.category'])
                                               ->where('warehouse_id', $warehouseId)
                                               ->where('product_id', $productId)
                                               ->firstOrFail();

            return response()->json([
                'status' => 'success',
                'message' => 'تم جلب تفاصيل المنتج بنجاح',
                'data' => [
                    'warehouse' => [
                        'id' => $warehouseProduct->warehouse->id,
                        'name' => $warehouseProduct->warehouse->name,
                        'location' => $warehouseProduct->warehouse->location,
                    ],
                    'product' => [
                        'id' => $warehouseProduct->product->id,
                        'name' => $warehouseProduct->product->name,
                        'sku' => $warehouseProduct->product->sku,
                        'description' => $warehouseProduct->product->description,
                        'purchase_cost' => $warehouseProduct->product->purchase_cost,
                        'selling_price' => $warehouseProduct->product->selling_price,
                        'profit_amount' => $warehouseProduct->product->profit_amount,
                        'profit_margin' => $warehouseProduct->product->formatted_profit_margin,
                        'category' => [
                            'id' => $warehouseProduct->product->category->id ?? null,
                            'name' => $warehouseProduct->product->category->name ?? 'غير محدد',
                        ],
                        'main_image_url' => $warehouseProduct->product->main_image_url,
                        'secondary_image_urls' => $warehouseProduct->product->secondary_image_urls,
                    ],
                    'stock_info' => [
                        'quantity' => $warehouseProduct->quantity,
                        'sold_units' => $warehouseProduct->sold_units,
                        'available_stock' => $warehouseProduct->available_stock,
                        'total_value' => round($warehouseProduct->total_value, 2),
                        'total_profit' => round($warehouseProduct->total_profit, 2),
                    ],
                    'dates' => [
                        'added_at' => $warehouseProduct->created_at->format('Y-m-d H:i'),
                        'updated_at' => $warehouseProduct->updated_at->format('Y-m-d H:i'),
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطأ في جلب تفاصيل المنتج: ' . $e->getMessage(),
            ], 500);
        }
    }
}
