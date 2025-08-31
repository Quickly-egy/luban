<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WarehouseDamage;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\WarehouseProduct;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WarehouseDamageController extends Controller
{
    /**
     * Display a listing of warehouse damages
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = WarehouseDamage::with(['product', 'warehouse', 'reportedBy']);

            // Filter by warehouse
            if ($request->filled('warehouse_id')) {
                $query->forWarehouse($request->warehouse_id);
            }

            // Filter by product
            if ($request->filled('product_id')) {
                $query->forProduct($request->product_id);
            }

            // Filter by status
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            // Filter by date range
            if ($request->filled('start_date') && $request->filled('end_date')) {
                $query->byDateRange($request->start_date, $request->end_date);
            }

            // Sort by damage date (newest first)
            $query->orderBy('damage_date', 'desc');

            $damages = $query->paginate($request->get('per_page', 15));

            return response()->json([
                'success' => true,
                'message' => 'تم جلب قائمة توالف المخازن بنجاح',
                'data' => $damages
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب توالف المخازن',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a new warehouse damage
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'product_id' => 'required|exists:products,id',
                'warehouse_id' => 'required|exists:warehouses,id',
                'quantity' => 'required|integer|min:1',
                'reason' => 'required|string|max:1000',
                'notes' => 'nullable|string|max:2000',
                'damage_date' => 'required|date|before_or_equal:today',
                'unit_cost' => 'nullable|numeric|min:0',
                'status' => ['nullable', Rule::in(['pending', 'confirmed', 'rejected'])]
            ]);

            // Check if product exists in warehouse
            $warehouseProduct = WarehouseProduct::where('warehouse_id', $request->warehouse_id)
                                              ->where('product_id', $request->product_id)
                                              ->first();

            if (!$warehouseProduct) {
                return response()->json([
                    'success' => false,
                    'message' => 'المنتج غير موجود في هذا المخزن'
                ], 422);
            }

            // Check if available quantity is sufficient
            if ($warehouseProduct->available_stock < $request->quantity) {
                return response()->json([
                    'success' => false,
                    'message' => 'الكمية المطلوبة أكبر من الكمية المتاحة في المخزن',
                    'available_quantity' => $warehouseProduct->available_stock
                ], 422);
            }

            DB::beginTransaction();

            $product = Product::find($request->product_id);
            
            $damageData = $request->only([
                'product_id', 'warehouse_id', 'quantity', 'reason', 'notes', 'damage_date'
            ]);
            
            $damageData['reported_by'] = Auth::id();
            $damageData['status'] = $request->status ?? 'pending';
            $damageData['unit_cost'] = $request->unit_cost ?? $product->purchase_cost;
            $damageData['total_loss'] = $damageData['unit_cost'] * $request->quantity;

            $damage = WarehouseDamage::create($damageData);

            DB::commit();

            $damage->load(['product', 'warehouse', 'reportedBy']);

            return response()->json([
                'success' => true,
                'message' => 'تم تسجيل التلف بنجاح',
                'data' => $damage
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات غير صحيحة',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تسجيل التلف',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified warehouse damage
     */
    public function show($id): JsonResponse
    {
        try {
            $damage = WarehouseDamage::with(['product', 'warehouse', 'reportedBy'])->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'تم جلب بيانات التلف بنجاح',
                'data' => $damage
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'التلف غير موجود'
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب بيانات التلف',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified warehouse damage
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $damage = WarehouseDamage::findOrFail($id);

            // Prevent updating confirmed damages
            if ($damage->status === 'confirmed') {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن تعديل التلف المؤكد'
                ], 422);
            }

            $request->validate([
                'quantity' => 'sometimes|integer|min:1',
                'reason' => 'sometimes|string|max:1000',
                'notes' => 'nullable|string|max:2000',
                'damage_date' => 'sometimes|date|before_or_equal:today',
                'unit_cost' => 'nullable|numeric|min:0',
                'status' => ['sometimes', Rule::in(['pending', 'confirmed', 'rejected'])]
            ]);

            // If quantity is being updated, check available stock
            if ($request->filled('quantity') && $request->quantity != $damage->quantity) {
                $warehouseProduct = WarehouseProduct::where('warehouse_id', $damage->warehouse_id)
                                                  ->where('product_id', $damage->product_id)
                                                  ->first();

                if ($warehouseProduct && $warehouseProduct->available_stock < $request->quantity) {
                    return response()->json([
                        'success' => false,
                        'message' => 'الكمية المطلوبة أكبر من الكمية المتاحة في المخزن',
                        'available_quantity' => $warehouseProduct->available_stock
                    ], 422);
                }
            }

            DB::beginTransaction();

            $updateData = $request->only([
                'quantity', 'reason', 'notes', 'damage_date', 'unit_cost', 'status'
            ]);

            // Recalculate total loss if quantity or unit cost changed
            if (isset($updateData['quantity']) || isset($updateData['unit_cost'])) {
                $quantity = $updateData['quantity'] ?? $damage->quantity;
                $unitCost = $updateData['unit_cost'] ?? $damage->unit_cost;
                $updateData['total_loss'] = $quantity * $unitCost;
            }

            $damage->update($updateData);

            DB::commit();

            $damage->load(['product', 'warehouse', 'reportedBy']);

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث بيانات التلف بنجاح',
                'data' => $damage
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'التلف غير موجود'
            ], 404);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات غير صحيحة',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث بيانات التلف',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified warehouse damage
     */
    public function destroy($id): JsonResponse
    {
        try {
            $damage = WarehouseDamage::findOrFail($id);

            // Prevent deleting confirmed damages
            if ($damage->status === 'confirmed') {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن حذف التلف المؤكد'
                ], 422);
            }

            $damage->delete();

            return response()->json([
                'success' => true,
                'message' => 'تم حذف التلف بنجاح'
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'التلف غير موجود'
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف التلف',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Confirm a warehouse damage
     */
    public function confirm($id): JsonResponse
    {
        try {
            $damage = WarehouseDamage::findOrFail($id);

            if ($damage->status === 'confirmed') {
                return response()->json([
                    'success' => false,
                    'message' => 'التلف مؤكد بالفعل'
                ], 422);
            }

            DB::beginTransaction();

            $damage->confirm();

            DB::commit();

            $damage->load(['product', 'warehouse', 'reportedBy']);

            return response()->json([
                'success' => true,
                'message' => 'تم تأكيد التلف وتحديث المخزون بنجاح',
                'data' => $damage
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'التلف غير موجود'
            ], 404);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تأكيد التلف',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reject a warehouse damage
     */
    public function reject($id): JsonResponse
    {
        try {
            $damage = WarehouseDamage::findOrFail($id);

            if ($damage->status === 'confirmed') {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن رفض التلف المؤكد'
                ], 422);
            }

            $damage->reject();

            $damage->load(['product', 'warehouse', 'reportedBy']);

            return response()->json([
                'success' => true,
                'message' => 'تم رفض التلف بنجاح',
                'data' => $damage
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'التلف غير موجود'
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء رفض التلف',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get damage statistics
     */
    public function statistics(Request $request): JsonResponse
    {
        try {
            $query = WarehouseDamage::confirmed();

            // Filter by date range
            if ($request->filled('start_date') && $request->filled('end_date')) {
                $query->byDateRange($request->start_date, $request->end_date);
            }

            // Filter by warehouse
            if ($request->filled('warehouse_id')) {
                $query->forWarehouse($request->warehouse_id);
            }

            $statistics = [
                'total_damages' => $query->count(),
                'total_quantity' => $query->sum('quantity'),
                'total_loss_amount' => $query->sum('total_loss'),
                'damages_by_warehouse' => WarehouseDamage::confirmed()
                    ->with('warehouse')
                    ->select('warehouse_id')
                    ->selectRaw('COUNT(*) as count, SUM(quantity) as total_quantity, SUM(total_loss) as total_loss')
                    ->groupBy('warehouse_id')
                    ->get(),
                'damages_by_product' => WarehouseDamage::confirmed()
                    ->with('product')
                    ->select('product_id')
                    ->selectRaw('COUNT(*) as count, SUM(quantity) as total_quantity, SUM(total_loss) as total_loss')
                    ->groupBy('product_id')
                    ->orderByDesc('total_loss')
                    ->limit(10)
                    ->get()
            ];

            return response()->json([
                'success' => true,
                'message' => 'تم جلب إحصائيات التوالف بنجاح',
                'data' => $statistics
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب إحصائيات التوالف',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get products available in a specific warehouse
     */
    public function getWarehouseProducts($warehouseId): JsonResponse
    {
        try {
            $warehouseProducts = WarehouseProduct::with('product')
                ->forWarehouse($warehouseId)
                ->available()
                ->get()
                ->map(function ($wp) {
                    return [
                        'product_id' => $wp->product_id,
                        'product_name' => $wp->product->name,
                        'product_sku' => $wp->product->sku,
                        'available_quantity' => $wp->available_stock,
                        'unit_cost' => $wp->product->purchase_cost
                    ];
                });

            return response()->json([
                'success' => true,
                'message' => 'تم جلب منتجات المخزن بنجاح',
                'data' => $warehouseProducts
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب منتجات المخزن',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 