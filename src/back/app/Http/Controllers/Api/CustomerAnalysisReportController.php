<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Client;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CustomerAnalysisReportController extends Controller
{
    public function report($client_id)
    {
        $client = Client::find($client_id);
        if (!$client) {
            return response()->json([
                'success' => false,
                'message' => 'العميل غير موجود'
            ], 404);
        }

        $orders = Order::where('client_id', $client_id)
            ->orderBy('created_at', 'asc')
            ->get();

        $ordersDesc = $orders->sortByDesc('created_at');

        $firstOrder = $orders->first();
        $lastOrder = $ordersDesc->first();
        $totalOrders = $orders->count();
        $totalAmount = $orders->sum('final_amount');
        $avgOrderValue = $totalOrders > 0 ? round($totalAmount / $totalOrders, 2) : 0;

        // متوسط عدد الأيام بين الطلبات
        $daysBetween = null;
        if ($totalOrders > 1) {
            $dates = $orders->pluck('created_at')->map(fn($d) => Carbon::parse($d)->timestamp)->toArray();
            $diffs = [];
            for ($i = 1; $i < count($dates); $i++) {
                $diffs[] = ($dates[$i] - $dates[$i-1]) / 86400;
            }
            $daysBetween = round(array_sum($diffs) / count($diffs), 2);
        }

        // نوع الدفع المفضل
        $favPayment = $orders->groupBy('payment_method')->sortByDesc(fn($g) => $g->count())->keys()->first();

        // حالة العميل
        $lastOrderDate = $lastOrder ? Carbon::parse($lastOrder->created_at) : null;
        $now = Carbon::now();
        if ($lastOrderDate) {
            $daysSinceLast = $lastOrderDate->diffInDays($now);
            if ($daysSinceLast <= 30) {
                $clientStatus = 'نشط';
            } elseif ($daysSinceLast <= 90) {
                $clientStatus = 'غير نشط';
            } else {
                $clientStatus = 'منقطع';
            }
        } else {
            $clientStatus = 'لم يطلب بعد';
        }

        // المدينة (من آخر عنوان)
        $city = $client->addresses()->latest()->first()?->city;

        return response()->json([
            'success' => true,
            'data' => [
                'client_name' => $client->name,
                'city' => $city,
                'first_order_date' => $firstOrder ? $firstOrder->created_at->toDateString() : null,
                'last_order_date' => $lastOrder ? $lastOrder->created_at->toDateString() : null,
                'avg_days_between_orders' => $daysBetween,
                'total_orders' => $totalOrders,
                'total_amount' => $totalAmount,
                'avg_order_value' => $avgOrderValue,
                'fav_payment_method' => $favPayment,
                'client_status' => $clientStatus,
            ]
        ]);
    }

    public function reportAll(Request $request)
    {
        $clients = \App\Models\Client::with('addresses')->get();
        $now = Carbon::now();
        $allReports = [];
        $active = $inactive = $disconnected = 0;

        // فلاتر من الريكوست
        $fromDate = $request->get('from_date') ? Carbon::parse($request->get('from_date'))->startOfDay() : null;
        $toDate = $request->get('to_date') ? Carbon::parse($request->get('to_date'))->endOfDay() : null;
        $filterCity = $request->get('city');
        $filterStatus = $request->get('client_status'); // نشط/غير نشط/منقطع
        $minOrders = $request->get('min_orders');
        $maxOrders = $request->get('max_orders');
        $minTotal = $request->get('min_total');
        $maxTotal = $request->get('max_total');
        $favPaymentFilter = $request->get('fav_payment_method');
        $maxAvgDays = $request->get('max_avg_days_between_orders');
        $newClientsOnly = $request->boolean('new_clients_only');

        foreach ($clients as $client) {
            $ordersQuery = Order::where('client_id', $client->id);
            if ($fromDate && $toDate) {
                $ordersQuery = $ordersQuery->whereBetween('created_at', [$fromDate, $toDate]);
            }
            $orders = $ordersQuery->orderBy('created_at', 'asc')->get();
            $ordersDesc = $orders->sortByDesc('created_at');
            $firstOrder = $orders->first();
            $lastOrder = $ordersDesc->first();
            $totalOrders = $orders->count();
            $totalAmount = $orders->sum('final_amount');
            $avgOrderValue = $totalOrders > 0 ? round($totalAmount / $totalOrders, 2) : 0;
            $daysBetween = null;
            if ($totalOrders > 1) {
                $dates = $orders->pluck('created_at')->map(fn($d) => Carbon::parse($d)->timestamp)->toArray();
                $diffs = [];
                for ($i = 1; $i < count($dates); $i++) {
                    $diffs[] = ($dates[$i] - $dates[$i-1]) / 86400;
                }
                $daysBetween = round(array_sum($diffs) / count($diffs), 2);
            }
            $favPayment = $orders->groupBy('payment_method')->sortByDesc(fn($g) => $g->count())->keys()->first();
            $lastOrderDate = $lastOrder ? Carbon::parse($lastOrder->created_at) : null;
            if ($lastOrderDate) {
                $daysSinceLast = $lastOrderDate->diffInDays($now);
                if ($daysSinceLast <= 30) {
                    $clientStatus = 'نشط';
                    $active++;
                } elseif ($daysSinceLast <= 90) {
                    $clientStatus = 'غير نشط';
                    $inactive++;
                } else {
                    $clientStatus = 'منقطع';
                    $disconnected++;
                }
            } else {
                $clientStatus = 'لم يطلب بعد';
            }
            $city = $client->addresses->sortByDesc('created_at')->first()?->city;
            $addressesCount = $client->addresses->count();
            $joinedAt = $client->created_at ? $client->created_at->toDateString() : null;

            // تطبيق الفلاتر
            if ($filterCity && $city && strtolower($city) !== strtolower($filterCity)) continue;
            if ($filterStatus && $clientStatus !== $filterStatus) continue;
            if ($minOrders && $totalOrders < $minOrders) continue;
            if ($maxOrders && $totalOrders > $maxOrders) continue;
            if ($minTotal && $totalAmount < $minTotal) continue;
            if ($maxTotal && $totalAmount > $maxTotal) continue;
            if ($favPaymentFilter && $favPayment !== $favPaymentFilter) continue;
            if ($maxAvgDays && $daysBetween !== null && $daysBetween > $maxAvgDays) continue;
            if ($newClientsOnly && $firstOrder && $fromDate && $toDate) {
                if (!(Carbon::parse($firstOrder->created_at)->between($fromDate, $toDate))) continue;
            }

            $allReports[] = [
                'client_id' => $client->id,
                'client_name' => $client->name ?? trim(($client->first_name ?? '') . ' ' . ($client->last_name ?? '')),
                'city' => $city,
                'joined_at' => $joinedAt,
                'first_order_date' => $firstOrder ? $firstOrder->created_at->toDateString() : null,
                'last_order_date' => $lastOrder ? $lastOrder->created_at->toDateString() : null,
                'avg_days_between_orders' => $daysBetween,
                'total_orders' => $totalOrders,
                'total_amount' => $totalAmount,
                'avg_order_value' => $avgOrderValue,
                'fav_payment_method' => $favPayment,
                'client_status' => $clientStatus,
                'addresses_count' => $addressesCount,
            ];
        }
        return response()->json([
            'success' => true,
            'data' => [
                'clients' => $allReports,
                'summary' => [
                    'active' => $active,
                    'inactive' => $inactive,
                    'disconnected' => $disconnected
                ]
            ]
        ]);
    }
}
