<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OrderReportController extends Controller
{
    public function report(Request $request)
    {
        // تحديد الفترة الزمنية
        $period = $request->get('period', 'today');
        $from = $request->get('from_date');
        $to = $request->get('to_date');
        $now = Carbon::now();

        switch ($period) {
            case 'week':
                $fromDate = $now->copy()->startOfWeek();
                $toDate = $now->copy()->endOfWeek();
                break;
            case 'month':
                $fromDate = $now->copy()->startOfMonth();
                $toDate = $now->copy()->endOfMonth();
                break;
            case 'quarter':
                $fromDate = $now->copy()->firstOfQuarter();
                $toDate = $now->copy()->lastOfQuarter();
                break;
            case 'half':
                $fromDate = $now->month <= 6 ? $now->copy()->startOfYear() : $now->copy()->startOfYear()->addMonths(6);
                $toDate = $now->month <= 6 ? $now->copy()->startOfYear()->addMonths(5)->endOfMonth() : $now->copy()->endOfYear();
                break;
            case 'year':
                $fromDate = $now->copy()->startOfYear();
                $toDate = $now->copy()->endOfYear();
                break;
            case 'custom':
                $fromDate = $from ? Carbon::parse($from) : $now->copy()->startOfMonth();
                $toDate = $to ? Carbon::parse($to) : $now;
                break;
            case 'today':
            default:
                $fromDate = $now->copy()->startOfDay();
                $toDate = $now->copy()->endOfDay();
                break;
        }

        // الفترة السابقة
        $prevFrom = $fromDate->copy()->subDays($toDate->diffInDays($fromDate) + 1);
        $prevTo = $fromDate->copy()->subDay();

        // 1. عدد الطلبات الجديدة اليوم (أو الفترة)
        $newOrders = Order::whereBetween('created_at', [$fromDate, $toDate])->count();

        // 2. عدد الطلبات الجارية الآن (قيد التجهيز أو قيد الشحن)
        $currentOrders = Order::whereBetween('created_at', [$fromDate, $toDate])
            ->whereIn('status', ['processing', 'preparing', 'shipped'])
            ->count();

        // 3. عدد الطلبات التي تم تسليمها بنجاح
        $deliveredOrders = Order::whereBetween('created_at', [$fromDate, $toDate])
            ->where('status', 'delivered')
            ->count();

        // 4. عدد الطلبات الراجعة أو الملغاة
        $returnedOrCancelled = Order::whereBetween('created_at', [$fromDate, $toDate])
            ->whereIn('status', ['returned', 'cancelled'])
            ->count();

        // عدد المنتجات التي أوشكت على النفاد
        $stockSetting = \App\Models\StockSetting::where('is_active', true)->first();
        $threshold = $stockSetting ? $stockSetting->low_stock_threshold : 10;
        $lowStockProductsCount = \App\Models\Product::with('warehouseProducts')
            ->where('is_available', true)
            ->get()
            ->filter(function ($product) use ($threshold) {
                $totalStock = $product->warehouseProducts->sum(function ($wp) {
                    return $wp->quantity - $wp->sold_units;
                });
                return $totalStock <= $threshold && $totalStock >= 0;
            })->count();

        // إجمالي المبيعات اليوم (أو الفترة)
        $totalSales = \App\Models\Order::whereBetween('created_at', [$fromDate, $toDate])
            ->where('status', 'delivered')
            ->sum('final_amount');

        // إجمالي المبالغ المحصلة من شركة الشحن (COD) للطلبات المكتملة فقط
        $totalCOD = \App\Models\Order::whereBetween('created_at', [$fromDate, $toDate])
            ->where('status', 'delivered')
            ->where('payment_method', 'cod')
            ->sum('final_amount');

        // 5. أكثر 10 بلاد للطلبات مقارنة بالفترة السابقة
        $topCountries = DB::table('orders')
            ->join('client_addresses', 'orders.client_address_id', '=', 'client_addresses.id')
            ->select('client_addresses.country as country', DB::raw('count(*) as orders'))
            ->whereBetween('orders.created_at', [$fromDate, $toDate])
            ->groupBy('client_addresses.country')
            ->orderByDesc('orders')
            ->limit(10)
            ->get()
            ->map(function($row) use ($prevFrom, $prevTo) {
                $prevCount = DB::table('orders')
                    ->join('client_addresses', 'orders.client_address_id', '=', 'client_addresses.id')
                    ->where('client_addresses.country', $row->country)
                    ->whereBetween('orders.created_at', [$prevFrom, $prevTo])
                    ->count();
                return [
                    'country' => $row->country,
                    'orders' => $row->orders,
                    'previous_period' => $prevCount
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'new_orders' => $newOrders,
                'current_orders' => $currentOrders,
                'delivered_orders' => $deliveredOrders,
                'returned_or_cancelled_orders' => $returnedOrCancelled,
                'low_stock_products' => $lowStockProductsCount,
                'total_sales' => $totalSales,
                'total_cod_collected' => $totalCOD,
                'top_countries' => $topCountries,
                'from_date' => $fromDate->toDateString(),
                'to_date' => $toDate->toDateString(),
                'previous_from_date' => $prevFrom->toDateString(),
                'previous_to_date' => $prevTo->toDateString(),
            ]
        ]);
    }
}
