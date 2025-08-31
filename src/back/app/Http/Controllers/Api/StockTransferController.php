<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockTransfer;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\WarehouseProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class StockTransferController extends Controller
{
    /**
     * Display a listing of stock transfers
     */
    public function index(Request $request)
    {
        try {
            $query = StockTransfer::with(['product', 'fromWarehouse', 'toWarehouse']);

            // Filter by status
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            // Filter by warehouse (from or to)
            if ($request->filled('warehouse_id')) {
                $query->where(function($q) use ($request) {
                    $q->where('from_warehouse_id', $request->warehouse_id)
                      ->orWhere('to_warehouse_id', $request->warehouse_id);
                });
            }

            // Filter by product
            if ($request->filled('product_id')) {
                $query->where('product_id', $request->product_id);
            }

            // Search by transfer code
            if ($request->filled('search')) {
                $query->where('transfer_code', 'like', '%' . $request->search . '%');
            }

            $transfers = $query->orderBy('created_at', 'desc')
                             ->paginate($request->get('per_page', 15));

            return response()->json([
                'success' => true,
                'message' => 'تم جلب تحويلات المخزون بنجاح',
                'data' => $transfers
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب التحويلات',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a new stock transfer
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'product_id' => 'required|exists:products,id',
                'from_warehouse_id' => 'required|exists:warehouses,id',
                'to_warehouse_id' => 'required|exists:warehouses,id|different:from_warehouse_id',
                'quantity' => 'required|integer|min:1',
                'transfer_type' => 'required|in:partial,full',
                'notes' => 'nullable|string|max:1000'
            ], [
                'product_id.required' => 'المنتج مطلوب',
                'product_id.exists' => 'المنتج غير موجود',
                'from_warehouse_id.required' => 'المخزن المصدر مطلوب',
                'from_warehouse_id.exists' => 'المخزن المصدر غير موجود',
                'to_warehouse_id.required' => 'المخزن المستقبل مطلوب',
                'to_warehouse_id.exists' => 'المخزن المستقبل غير موجود',
                'to_warehouse_id.different' => 'لا يمكن تحويل المنتج إلى نفس المخزن',
                'quantity.required' => 'الكمية مطلوبة',
                'quantity.integer' => 'الكمية يجب أن تكون رقم صحيح',
                'quantity.min' => 'الكمية يجب أن تكون أكبر من صفر',
                'transfer_type.required' => 'نوع التحويل مطلوب',
                'transfer_type.in' => 'نوع التحويل غير صحيح',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'البيانات المدخلة غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Check if product exists in source warehouse
            $sourceWarehouseProduct = WarehouseProduct::where('warehouse_id', $request->from_warehouse_id)
                                                    ->where('product_id', $request->product_id)
                                                    ->first();

            if (!$sourceWarehouseProduct) {
                return response()->json([
                    'success' => false,
                    'message' => 'المنتج غير موجود في المخزن المصدر'
                ], 400);
            }

            // Check if available quantity is sufficient
            $availableQuantity = $sourceWarehouseProduct->quantity - $sourceWarehouseProduct->sold_units;
            if ($availableQuantity < $request->quantity) {
                return response()->json([
                    'success' => false,
                    'message' => "الكمية المتاحة غير كافية. الكمية المتاحة: {$availableQuantity}"
                ], 400);
            }

            // For full transfer, ensure we're transferring all available stock
            if ($request->transfer_type === 'full') {
                $request->merge(['quantity' => $availableQuantity]);
            }

            $transfer = StockTransfer::create($request->all());

            $transfer->load(['product', 'fromWarehouse', 'toWarehouse']);

            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء طلب التحويل بنجاح',
                'data' => $transfer
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إنشاء التحويل',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified stock transfer
     */
    public function show($id)
    {
        try {
            $transfer = StockTransfer::with(['product', 'fromWarehouse', 'toWarehouse'])->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'تم جلب تفاصيل التحويل بنجاح',
                'data' => $transfer
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'التحويل غير موجود',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Execute/Complete the stock transfer
     */
    public function execute($id)
    {
        try {
            $transfer = StockTransfer::findOrFail($id);

            if (!$transfer->canBeCompleted()) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن تنفيذ هذا التحويل'
                ], 400);
            }

            DB::beginTransaction();

            try {
                // Get source warehouse product
                $sourceWarehouseProduct = WarehouseProduct::where('warehouse_id', $transfer->from_warehouse_id)
                                                        ->where('product_id', $transfer->product_id)
                                                        ->first();

                if (!$sourceWarehouseProduct) {
                    throw new \Exception('المنتج غير موجود في المخزن المصدر');
                }

                // Check available quantity again
                $availableQuantity = $sourceWarehouseProduct->quantity - $sourceWarehouseProduct->sold_units;
                if ($availableQuantity < $transfer->quantity) {
                    throw new \Exception("الكمية المتاحة غير كافية. الكمية المتاحة: {$availableQuantity}");
                }

                // Reduce quantity from source warehouse
                $sourceWarehouseProduct->quantity -= $transfer->quantity;
                $sourceWarehouseProduct->save();

                // Add quantity to destination warehouse
                $destinationWarehouseProduct = WarehouseProduct::firstOrCreate([
                    'warehouse_id' => $transfer->to_warehouse_id,
                    'product_id' => $transfer->product_id
                ], [
                    'quantity' => 0,
                    'sold_units' => 0
                ]);

                $destinationWarehouseProduct->quantity += $transfer->quantity;
                $destinationWarehouseProduct->save();

                // Update transfer status
                $transfer->update([
                    'status' => 'completed',
                    'transferred_at' => now()
                ]);

                DB::commit();

                $transfer->load(['product', 'fromWarehouse', 'toWarehouse']);

                return response()->json([
                    'success' => true,
                    'message' => 'تم تنفيذ التحويل بنجاح',
                    'data' => $transfer
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تنفيذ التحويل',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel a stock transfer
     */
    public function cancel($id)
    {
        try {
            $transfer = StockTransfer::findOrFail($id);

            if (!$transfer->canBeCancelled()) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن إلغاء هذا التحويل'
                ], 400);
            }

            $transfer->update(['status' => 'cancelled']);

            $transfer->load(['product', 'fromWarehouse', 'toWarehouse']);

            return response()->json([
                'success' => true,
                'message' => 'تم إلغاء التحويل بنجاح',
                'data' => $transfer
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إلغاء التحويل',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Quick transfer - transfer partial or full stock
     */
    public function quickTransfer(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'product_id' => 'required|exists:products,id',
                'from_warehouse_id' => 'required|exists:warehouses,id',
                'to_warehouse_id' => 'required|exists:warehouses,id|different:from_warehouse_id',
                'quantity' => 'required_if:transfer_type,partial|integer|min:1',
                'transfer_type' => 'required|in:partial,full',
                'notes' => 'nullable|string|max:1000'
            ], [
                'product_id.required' => 'المنتج مطلوب',
                'from_warehouse_id.required' => 'المخزن المصدر مطلوب',
                'to_warehouse_id.required' => 'المخزن المستقبل مطلوب',
                'to_warehouse_id.different' => 'لا يمكن تحويل المنتج إلى نفس المخزن',
                'quantity.required_if' => 'الكمية مطلوبة للتحويل الجزئي',
                'transfer_type.required' => 'نوع التحويل مطلوب'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'البيانات المدخلة غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Get source warehouse product
            $sourceWarehouseProduct = WarehouseProduct::where('warehouse_id', $request->from_warehouse_id)
                                                    ->where('product_id', $request->product_id)
                                                    ->first();

            if (!$sourceWarehouseProduct) {
                return response()->json([
                    'success' => false,
                    'message' => 'المنتج غير موجود في المخزن المصدر'
                ], 400);
            }

            $availableQuantity = $sourceWarehouseProduct->quantity - $sourceWarehouseProduct->sold_units;

            if ($availableQuantity <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا توجد كمية متاحة للتحويل'
                ], 400);
            }

            // Determine transfer quantity
            $transferQuantity = $request->transfer_type === 'full' 
                              ? $availableQuantity 
                              : $request->quantity;

            if ($transferQuantity > $availableQuantity) {
                return response()->json([
                    'success' => false,
                    'message' => "الكمية المطلوبة أكبر من المتاحة. الكمية المتاحة: {$availableQuantity}"
                ], 400);
            }

            DB::beginTransaction();

            try {
                // Create and execute transfer in one step
                $transfer = StockTransfer::create([
                    'product_id' => $request->product_id,
                    'from_warehouse_id' => $request->from_warehouse_id,
                    'to_warehouse_id' => $request->to_warehouse_id,
                    'quantity' => $transferQuantity,
                    'transfer_type' => $request->transfer_type,
                    'notes' => $request->notes,
                    'status' => 'completed',
                    'transferred_at' => now()
                ]);

                // Update source warehouse
                $sourceWarehouseProduct->quantity -= $transferQuantity;
                $sourceWarehouseProduct->save();

                // Update destination warehouse
                $destinationWarehouseProduct = WarehouseProduct::firstOrCreate([
                    'warehouse_id' => $request->to_warehouse_id,
                    'product_id' => $request->product_id
                ], [
                    'quantity' => 0,
                    'sold_units' => 0
                ]);

                $destinationWarehouseProduct->quantity += $transferQuantity;
                $destinationWarehouseProduct->save();

                DB::commit();

                $transfer->load(['product', 'fromWarehouse', 'toWarehouse']);

                return response()->json([
                    'success' => true,
                    'message' => 'تم تحويل المنتج بنجاح',
                    'data' => $transfer
                ], 201);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء التحويل',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get transfer history for a specific product
     */
    public function getProductTransferHistory($productId)
    {
        try {
            $transfers = StockTransfer::where('product_id', $productId)
                                   ->with(['fromWarehouse', 'toWarehouse'])
                                   ->orderBy('created_at', 'desc')
                                   ->get();

            return response()->json([
                'success' => true,
                'message' => 'تم جلب تاريخ التحويلات بنجاح',
                'data' => $transfers
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب التاريخ',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get available products in a warehouse for transfer
     */
    public function getAvailableProducts($warehouseId)
    {
        try {
            $products = WarehouseProduct::where('warehouse_id', $warehouseId)
                                      ->whereRaw('quantity > sold_units')
                                      ->with('product')
                                      ->get()
                                      ->map(function($warehouseProduct) {
                                          return [
                                              'product_id' => $warehouseProduct->product_id,
                                              'product_name' => $warehouseProduct->product->name,
                                              'product_sku' => $warehouseProduct->product->sku,
                                              'total_quantity' => $warehouseProduct->quantity,
                                              'sold_quantity' => $warehouseProduct->sold_units,
                                              'available_quantity' => $warehouseProduct->quantity - $warehouseProduct->sold_units
                                          ];
                                      });

            return response()->json([
                'success' => true,
                'message' => 'تم جلب المنتجات المتاحة بنجاح',
                'data' => $products
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب المنتجات',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
