<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\Product;
use App\Models\Order;
use App\Models\StockSetting;
use App\Models\WarehouseProduct;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AdminAlertsController extends Controller
{
    /**
     * الحصول على جميع التنبيهات الإدارية
     */
    public function getAllAlerts(): JsonResponse
    {
        try {
            // جلب جميع التنبيهات
            $unansweredTickets = $this->getUnansweredTickets();
            $lowStockProducts = $this->getLowStockProducts();
            $delayedOrders = $this->getDelayedOrders();

            // إحصائيات سريعة
            $stats = [
                'unanswered_tickets_count' => count($unansweredTickets),
                'low_stock_products_count' => count($lowStockProducts),
                'delayed_orders_count' => count($delayedOrders),
                'total_alerts' => count($unansweredTickets) + count($lowStockProducts) + count($delayedOrders)
            ];

            return response()->json([
                'success' => true,
                'message' => 'تم جلب التنبيهات بنجاح',
                'data' => [
                    'stats' => $stats,
                    'alerts' => [
                        'unanswered_tickets' => $unansweredTickets,
                        'low_stock_products' => $lowStockProducts,
                        'delayed_orders' => $delayedOrders
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب التنبيهات',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * الحصول على التذاكر غير المردود عليها
     */
    public function getUnansweredTicketsAlert(): JsonResponse
    {
        try {
            $tickets = $this->getUnansweredTickets();

            return response()->json([
                'success' => true,
                'message' => 'تم جلب التذاكر غير المردود عليها بنجاح',
                'data' => [
                    'count' => count($tickets),
                    'tickets' => $tickets
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب التذاكر',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * الحصول على المنتجات ذات المخزون المنخفض
     */
    public function getLowStockAlert(): JsonResponse
    {
        try {
            $products = $this->getLowStockProducts();

            return response()->json([
                'success' => true,
                'message' => 'تم جلب المنتجات ذات المخزون المنخفض بنجاح',
                'data' => [
                    'count' => count($products),
                    'products' => $products
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب المنتجات',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * الحصول على الطلبات المتأخرة
     */
    public function getDelayedOrdersAlert(): JsonResponse
    {
        try {
            $orders = $this->getDelayedOrders();

            return response()->json([
                'success' => true,
                'message' => 'تم جلب الطلبات المتأخرة بنجاح',
                'data' => [
                    'count' => count($orders),
                    'orders' => $orders
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب الطلبات',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * منطق جلب التذاكر غير المردود عليها
     */
    private function getUnansweredTickets(): array
    {
        $tickets = Ticket::with(['client:id,first_name,last_name,email', 'assignedTo:id,name'])
            ->where(function ($query) {
                // التذاكر المفتوحة أو قيد المعالجة
                $query->whereIn('status', ['open', 'in_progress'])
                    // آخر رد من العميل
                    ->where('last_reply_by_type', 'client');
            })
            ->orWhere(function ($query) {
                // التذاكر التي لم يرد عليها أحد منذ أكثر من 24 ساعة
                $query->whereIn('status', ['open', 'in_progress'])
                    ->where('last_reply_at', '<', Carbon::now()->subHours(24));
            })
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($ticket) {
                return [
                    'id' => $ticket->id,
                    'ticket_number' => $ticket->ticket_number,
                    'subject' => $ticket->subject,
                    'priority' => $ticket->priority,
                    'priority_text' => $ticket->priority_text,
                    'status' => $ticket->status,
                    'status_text' => $ticket->status_text,
                    'last_reply_at' => $ticket->last_reply_at?->format('Y-m-d H:i:s'),
                    'last_reply_by_type' => $ticket->last_reply_by_type,
                    'hours_since_last_reply' => $ticket->last_reply_at ? 
                        Carbon::parse($ticket->last_reply_at)->diffInHours(Carbon::now()) : null,
                    'client' => $ticket->client ? [
                        'id' => $ticket->client->id,
                        'name' => $ticket->client->first_name . ' ' . $ticket->client->last_name,
                        'email' => $ticket->client->email
                    ] : null,
                    'assigned_to' => $ticket->assignedTo ? [
                        'id' => $ticket->assignedTo->id,
                        'name' => $ticket->assignedTo->name
                    ] : null,
                    'created_at' => $ticket->created_at->format('Y-m-d H:i:s')
                ];
            })
            ->toArray();

        return $tickets;
    }

    /**
     * منطق جلب المنتجات ذات المخزون المنخفض
     */
    private function getLowStockProducts(): array
    {
        // جلب إعدادات المخزون
        $stockSetting = StockSetting::where('is_active', true)->first();
        $threshold = $stockSetting ? $stockSetting->low_stock_threshold : 10; // القيمة الافتراضية

        $products = Product::with(['category:id,name', 'warehouseProducts.warehouse:id,name'])
            ->where('is_available', true)
            ->get()
            ->filter(function ($product) use ($threshold) {
                $totalStock = $product->warehouseProducts->sum(function ($wp) {
                    return $wp->quantity - $wp->sold_units;
                });
                return $totalStock <= $threshold && $totalStock >= 0;
            })
            ->map(function ($product) use ($threshold) {
                $totalStock = $product->warehouseProducts->sum(function ($wp) {
                    return $wp->quantity - $wp->sold_units;
                });

                $warehouseDetails = $product->warehouseProducts->map(function ($wp) {
                    return [
                        'warehouse_id' => $wp->warehouse->id,
                        'warehouse_name' => $wp->warehouse->name,
                        'quantity' => $wp->quantity,
                        'sold_units' => $wp->sold_units,
                        'available' => $wp->quantity - $wp->sold_units
                    ];
                })->toArray();

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'category' => $product->category ? $product->category->name : null,
                    'total_available_stock' => $totalStock,
                    'threshold' => $threshold,
                    'percentage_of_threshold' => $threshold > 0 ? round(($totalStock / $threshold) * 100, 2) : 0,
                    'status' => $totalStock == 0 ? 'out_of_stock' : 'low_stock',
                    'status_text' => $totalStock == 0 ? 'نفد من المخزون' : 'مخزون منخفض',
                    'warehouse_details' => $warehouseDetails,
                    'main_image_url' => $product->main_image_url
                ];
            })
            ->sortBy('total_available_stock')
            ->values()
            ->toArray();

        return $products;
    }

    /**
     * منطق جلب الطلبات المتأخرة
     */
    private function getDelayedOrders(): array
    {
        $sevenDaysAgo = Carbon::now()->subDays(7);

        $orders = Order::with(['client:id,first_name,last_name,email,phone'])
            ->where('created_at', '<=', $sevenDaysAgo)
            // الطلبات التي ما زالت في الحالة الأساسية
            ->where('status', 'pending')
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($order) {
                $daysSinceCreation = Carbon::parse($order->created_at)->diffInDays(Carbon::now());

                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'status' => $order->status,
                    'status_text' => 'في انتظار التأكيد',
                    'internal_status' => $order->internal_status,
                    'total_amount' => $order->total_amount,
                    'payment_method' => $order->payment_method,
                    'created_at' => $order->created_at->format('Y-m-d H:i:s'),
                    'days_since_creation' => $daysSinceCreation,
                    'urgency_level' => $this->getUrgencyLevel($daysSinceCreation),
                    'client' => $order->client ? [
                        'id' => $order->client->id,
                        'name' => $order->client->first_name . ' ' . $order->client->last_name,
                        'email' => $order->client->email,
                        'phone' => $order->client->phone
                    ] : null
                ];
            })
            ->toArray();

        return $orders;
    }

    /**
     * تحديد مستوى الإلحاح بناءً على الأيام المنقضية
     */
    private function getUrgencyLevel(int $days): array
    {
        if ($days >= 30) {
            return ['level' => 'critical', 'text' => 'حرج جداً', 'color' => '#dc3545'];
        } elseif ($days >= 14) {
            return ['level' => 'high', 'text' => 'عالي', 'color' => '#fd7e14'];
        } elseif ($days >= 10) {
            return ['level' => 'medium', 'text' => 'متوسط', 'color' => '#ffc107'];
        } else {
            return ['level' => 'low', 'text' => 'منخفض', 'color' => '#28a745'];
        }
    }

    /**
     * الحصول على ملخص سريع للتنبيهات
     */
    public function getAlertsSummary(): JsonResponse
    {
        try {
            // عد التنبيهات بدون جلب التفاصيل
            $unansweredTicketsCount = Ticket::whereIn('status', ['open', 'in_progress'])
                ->where(function ($query) {
                    $query->where('last_reply_by_type', 'client')
                        ->orWhere('last_reply_at', '<', Carbon::now()->subHours(24));
                })
                ->count();

            $stockSetting = StockSetting::where('is_active', true)->first();
            $threshold = $stockSetting ? $stockSetting->low_stock_threshold : 10;
            
            $lowStockCount = Product::where('is_available', true)
                ->whereHas('warehouseProducts', function ($query) use ($threshold) {
                    $query->havingRaw('SUM(quantity - sold_units) <= ?', [$threshold]);
                })
                ->count();

            $delayedOrdersCount = Order::where('created_at', '<=', Carbon::now()->subDays(7))
                ->where('status', 'pending')
                ->count();

            return response()->json([
                'success' => true,
                'message' => 'تم جلب ملخص التنبيهات بنجاح',
                'data' => [
                    'unanswered_tickets' => $unansweredTicketsCount,
                    'low_stock_products' => $lowStockCount,
                    'delayed_orders' => $delayedOrdersCount,
                    'total_alerts' => $unansweredTicketsCount + $lowStockCount + $delayedOrdersCount,
                    'has_alerts' => ($unansweredTicketsCount + $lowStockCount + $delayedOrdersCount) > 0
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب ملخص التنبيهات',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 