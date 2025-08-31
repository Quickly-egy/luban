<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExternalBill;
use App\Models\Wallet;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class ExternalBillController extends Controller
{
    /**
     * عرض جميع الفواتير الخارجية
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 15);
            $status = $request->get('status');
            $walletId = $request->get('wallet_id');
            $paymentMethod = $request->get('payment_method');
            $startDate = $request->get('start_date');
            $endDate = $request->get('end_date');

            $query = ExternalBill::with(['wallet', 'order']);

            // فلترة حسب الحالة
            if ($status) {
                $query->where('status', $status);
            }

            // فلترة حسب المحفظة
            if ($walletId) {
                $query->where('wallet_id', $walletId);
            }

            // فلترة حسب طريقة الدفع
            if ($paymentMethod) {
                $query->where('payment_method', $paymentMethod);
            }

            // فلترة حسب التاريخ
            if ($startDate && $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate]);
            }

            $bills = $query->orderBy('created_at', 'desc')->paginate($perPage);

            return response()->json([
                'success' => true,
                'message' => 'تم جلب الفواتير الخارجية بنجاح',
                'data' => $bills->items(),
                'pagination' => [
                    'current_page' => $bills->currentPage(),
                    'last_page' => $bills->lastPage(),
                    'per_page' => $bills->perPage(),
                    'total' => $bills->total()
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب الفواتير الخارجية',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * إنشاء فاتورة خارجية جديدة
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_id' => 'required|exists:orders,id',
                'amount' => 'required|numeric|min:0.01',
                'payment_method' => 'required|string',
                'currency' => 'nullable|string|size:3',
                'description' => 'nullable|string',
                'due_date' => 'nullable|date|after:now'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            // التحقق من وجود الطلب
            $order = Order::find($request->order_id);
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'الطلب غير موجود'
                ], 404);
            }

            // إنشاء الفاتورة
            $bill = ExternalBill::createFromOrder(
                $request->order_id,
                $request->amount,
                $request->payment_method,
                $request->description
            );

            // تحديث العملة وتاريخ الاستحقاق إذا تم تمريرهما
            if ($request->currency) {
                $bill->currency = $request->currency;
            }
            if ($request->due_date) {
                $bill->due_date = $request->due_date;
            }
            $bill->save();

            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء الفاتورة الخارجية بنجاح',
                'data' => $bill->load(['wallet', 'order'])
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إنشاء الفاتورة الخارجية',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * إنشاء فاتورة خارجية من الطلب تلقائياً
     * يتم استدعاؤها عند إنشاء طلب جديد
     */
    public function createFromOrder(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_id' => 'required|exists:orders,id',
                'payment_method' => 'required|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            $order = Order::find($request->order_id);
            
            // التحقق من عدم وجود فاتورة سابقة لنفس الطلب
            $existingBill = ExternalBill::where('order_id', $order->id)->first();
            if ($existingBill) {
                return response()->json([
                    'success' => false,
                    'message' => 'يوجد فاتورة خارجية بالفعل لهذا الطلب',
                    'data' => $existingBill
                ], 409);
            }

            // إنشاء الفاتورة بناءً على بيانات الطلب
            $bill = ExternalBill::createFromOrder(
                $order->id,
                $order->total_amount ?? $order->grand_total ?? 0,
                $request->payment_method,
                "فاتورة خارجية للطلب رقم {$order->id}"
            );

            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء الفاتورة الخارجية من الطلب بنجاح',
                'data' => $bill->load(['wallet', 'order'])
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إنشاء الفاتورة من الطلب',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * عرض فاتورة خارجية محددة
     */
    public function show($id): JsonResponse
    {
        try {
            $bill = ExternalBill::with(['wallet', 'order', 'transactions'])->find($id);

            if (!$bill) {
                return response()->json([
                    'success' => false,
                    'message' => 'الفاتورة الخارجية غير موجودة'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'تم جلب بيانات الفاتورة الخارجية بنجاح',
                'data' => $bill
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب بيانات الفاتورة الخارجية',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * تأكيد دفع الفاتورة
     */
    public function markAsPaid(Request $request, $id): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'external_reference' => 'nullable|string',
                'payment_details' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            $bill = ExternalBill::find($id);

            if (!$bill) {
                return response()->json([
                    'success' => false,
                    'message' => 'الفاتورة الخارجية غير موجودة'
                ], 404);
            }

            if ($bill->status === 'paid') {
                return response()->json([
                    'success' => false,
                    'message' => 'الفاتورة مدفوعة بالفعل'
                ], 400);
            }

            $bill->markAsPaid(
                $request->external_reference,
                $request->payment_details
            );

            return response()->json([
                'success' => true,
                'message' => 'تم تأكيد دفع الفاتورة بنجاح',
                'data' => $bill->load(['wallet', 'order'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تأكيد دفع الفاتورة',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * إلغاء الفاتورة
     */
    public function cancel(Request $request, $id): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'reason' => 'nullable|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            $bill = ExternalBill::find($id);

            if (!$bill) {
                return response()->json([
                    'success' => false,
                    'message' => 'الفاتورة الخارجية غير موجودة'
                ], 404);
            }

            if ($bill->status === 'paid') {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن إلغاء فاتورة مدفوعة'
                ], 400);
            }

            $bill->cancel($request->reason);

            return response()->json([
                'success' => true,
                'message' => 'تم إلغاء الفاتورة بنجاح',
                'data' => $bill
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إلغاء الفاتورة',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * استرداد الفاتورة
     */
    public function refund(Request $request, $id): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'reason' => 'nullable|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            $bill = ExternalBill::find($id);

            if (!$bill) {
                return response()->json([
                    'success' => false,
                    'message' => 'الفاتورة الخارجية غير موجودة'
                ], 404);
            }

            $bill->refund($request->reason);

            return response()->json([
                'success' => true,
                'message' => 'تم استرداد الفاتورة بنجاح',
                'data' => $bill->load(['wallet', 'order'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * إحصائيات الفواتير الخارجية
     */
    public function statistics(Request $request): JsonResponse
    {
        try {
            $startDate = $request->get('start_date');
            $endDate = $request->get('end_date');
            $walletId = $request->get('wallet_id');

            $query = ExternalBill::query();

            if ($startDate && $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate]);
            }

            if ($walletId) {
                $query->where('wallet_id', $walletId);
            }

            $bills = $query->get();

            $statistics = [
                'total_bills' => $bills->count(),
                'pending_bills' => $bills->where('status', 'pending')->count(),
                'paid_bills' => $bills->where('status', 'paid')->count(),
                'cancelled_bills' => $bills->where('status', 'cancelled')->count(),
                'refunded_bills' => $bills->where('status', 'refunded')->count(),
                'total_amount' => $bills->sum('amount'),
                'paid_amount' => $bills->where('status', 'paid')->sum('amount'),
                'pending_amount' => $bills->where('status', 'pending')->sum('amount'),
                'by_payment_method' => $bills->groupBy('payment_method')->map(function($group) {
                    return [
                        'count' => $group->count(),
                        'total_amount' => $group->sum('amount'),
                        'paid_amount' => $group->where('status', 'paid')->sum('amount')
                    ];
                }),
                'by_wallet' => $bills->groupBy('wallet.name')->map(function($group) {
                    return [
                        'count' => $group->count(),
                        'total_amount' => $group->sum('amount'),
                        'paid_amount' => $group->where('status', 'paid')->sum('amount')
                    ];
                })
            ];

            return response()->json([
                'success' => true,
                'message' => 'تم جلب إحصائيات الفواتير الخارجية بنجاح',
                'data' => $statistics
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب الإحصائيات',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
