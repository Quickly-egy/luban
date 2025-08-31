<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\WarehouseProduct;
use Illuminate\Support\Carbon;

class SalesSummaryReportController extends Controller
{
    public function summary(Request $request)
    {
        $from = $request->input('from_date');
        $to = $request->input('to_date');
        $internalStatus = $request->input('status') ?: $request->input('internal_status');
        $productId = $request->input('product_id');
        $clientId = $request->input('client_id');
        $paymentMethod = $request->input('payment_method');

        $ordersQuery = Order::query();
        if ($from && $to) {
            $ordersQuery->whereBetween('created_at', [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()]);
        } elseif ($from) {
            $ordersQuery->where('created_at', '>=', Carbon::parse($from)->startOfDay());
        } elseif ($to) {
            $ordersQuery->where('created_at', '<=', Carbon::parse($to)->endOfDay());
        }
        if ($internalStatus) {
            $ordersQuery->where('internal_status', $internalStatus);
        }
        if ($clientId) {
            $ordersQuery->where('client_id', $clientId);
        }
        if ($paymentMethod) {
            $ordersQuery->where('payment_method', $paymentMethod);
        }
        $orders = $ordersQuery->get();
        $orderIds = $orders->pluck('id');

        // إحصائيات حسب الحالة الداخلية
        $statusCounts = [
            'completed' => Order::where('internal_status', 'completed')->count(),
            'cancelled' => Order::where('internal_status', 'cancelled')->count(),
            'shipping' => Order::where('internal_status', 'shipping')->count(),
            'preparing' => Order::where('internal_status', 'preparing')->count(),
        ];

        // إحصائيات حسب الفترات
        $now = Carbon::now();
        $periodCounts = [
            'today' => Order::whereDate('created_at', $now->toDateString())->count(),
            'week' => Order::whereBetween('created_at', [$now->startOfWeek(), $now->endOfWeek()])->count(),
            'month' => Order::whereMonth('created_at', $now->month)->whereYear('created_at', $now->year)->count(),
            'year' => Order::whereYear('created_at', $now->year)->count(),
        ];

        // إجماليات مالية للطلبات المكتملة فقط (internal_status = completed)
        $completedOrders = Order::where('internal_status', 'completed');
        if ($from && $to) {
            $completedOrders->whereBetween('created_at', [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()]);
        } elseif ($from) {
            $completedOrders->where('created_at', '>=', Carbon::parse($from)->startOfDay());
        } elseif ($to) {
            $completedOrders->where('created_at', '<=', Carbon::parse($to)->endOfDay());
        }
        if ($clientId) {
            $completedOrders->where('client_id', $clientId);
        }
        if ($paymentMethod) {
            $completedOrders->where('payment_method', $paymentMethod);
        }
        $completedOrderIds = $completedOrders->pluck('id');
        $completedOrderItems = OrderItem::whereIn('order_id', $completedOrderIds);
        if ($productId) {
            $completedOrderItems->where('product_id', $productId);
        }
        $completedOrderItems = $completedOrderItems->get();

        $totalSales = $completedOrderItems->sum('total_price');
        $totalCost = $completedOrderItems->sum(function($item) {
            return $item->quantity * ($item->product->purchase_cost ?? 0);
        });
        $totalShipping = Order::whereIn('id', $completedOrderIds)->sum('shipping_cost');
        $approxProfit = $totalSales - $totalCost;

        // تقرير المنتجات المباعة
        $products = Product::whereIn('id', $completedOrderItems->pluck('product_id')->unique())->get();
        $productDetails = $products->map(function($product) use ($completedOrderItems) {
            $items = $completedOrderItems->where('product_id', $product->id);
            $soldQty = $items->sum('quantity');
            $sales = $items->sum('total_price');
            $cost = $items->sum(function($item) use ($product) {
                return $item->quantity * ($product->purchase_cost ?? 0);
            });
            $profit = $sales - $cost;
            return [
                'product' => $product->name,
                'sold_quantity' => $soldQty,
                'sales' => $sales,
                'cost' => $cost,
                'profit' => $profit,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'status_counts' => $statusCounts,
            'period_counts' => $periodCounts,
            'summary' => [
                'total_sales' => $totalSales,
                'total_cost' => $totalCost,
                'total_shipping' => $totalShipping,
                'approx_profit' => $approxProfit,
            ],
            'products_report' => $productDetails,
        ]);
    }
}
