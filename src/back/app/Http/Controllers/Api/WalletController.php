<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class WalletController extends Controller
{
    /**
     * عرض جميع المحافظ
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 15);
            $type = $request->get('type'); // default, custom, all
            $isActive = $request->get('is_active');

            $query = Wallet::query();

            // فلترة حسب النوع
            if ($type && $type !== 'all') {
                $query->where('type', $type);
            }

            // فلترة حسب الحالة
            if ($isActive !== null) {
                $query->where('is_active', $isActive);
            }

            $wallets = $query->orderBy('type', 'asc')
                           ->orderBy('name', 'asc')
                           ->paginate($perPage);

            return response()->json([
                'success' => true,
                'message' => 'تم جلب المحافظ بنجاح',
                'data' => $wallets->items(),
                'pagination' => [
                    'current_page' => $wallets->currentPage(),
                    'last_page' => $wallets->lastPage(),
                    'per_page' => $wallets->perPage(),
                    'total' => $wallets->total()
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب المحافظ',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * إنشاء محفظة جديدة
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'payment_method' => 'required|string|max:100|unique:wallets,payment_method',
                'currency' => 'nullable|string|size:3',
                'description' => 'nullable|string',
                'settings' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            // إنشاء slug فريد
            $slug = Str::slug($request->name);
            $originalSlug = $slug;
            $counter = 1;
            
            while (Wallet::where('slug', $slug)->exists()) {
                $slug = $originalSlug . '-' . $counter;
                $counter++;
            }

            $wallet = Wallet::create([
                'name' => $request->name,
                'slug' => $slug,
                'type' => 'custom',
                'currency' => $request->currency ?? 'EGP',
                'payment_method' => $request->payment_method,
                'settings' => $request->settings ?? [],
                'description' => $request->description,
                'is_active' => true
            ]);

            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء المحفظة بنجاح',
                'data' => $wallet
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إنشاء المحفظة',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * عرض محفظة محددة
     */
    public function show($id): JsonResponse
    {
        try {
            $wallet = Wallet::with(['externalBills', 'transactions' => function($query) {
                $query->latest()->limit(10);
            }])->find($id);

            if (!$wallet) {
                return response()->json([
                    'success' => false,
                    'message' => 'المحفظة غير موجودة'
                ], 404);
            }

            // إحصائيات المحفظة
            $statistics = $wallet->getStatistics();

            return response()->json([
                'success' => true,
                'message' => 'تم جلب بيانات المحفظة بنجاح',
                'data' => [
                    'wallet' => $wallet,
                    'statistics' => $statistics,
                    'recent_transactions' => $wallet->transactions
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب بيانات المحفظة',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * تحديث محفظة
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $wallet = Wallet::find($id);

            if (!$wallet) {
                return response()->json([
                    'success' => false,
                    'message' => 'المحفظة غير موجودة'
                ], 404);
            }

            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|required|string|max:255',
                'payment_method' => 'sometimes|required|string|max:100|unique:wallets,payment_method,' . $id,
                'currency' => 'nullable|string|size:3',
                'description' => 'nullable|string',
                'settings' => 'nullable|array',
                'is_active' => 'sometimes|boolean'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            // منع تعديل المحافظ الافتراضية
            if ($wallet->type === 'default' && $request->has('payment_method')) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن تعديل طريقة الدفع للمحافظ الافتراضية'
                ], 403);
            }

            $wallet->update($request->only([
                'name', 'payment_method', 'currency', 'description', 'settings', 'is_active'
            ]));

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث المحفظة بنجاح',
                'data' => $wallet
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث المحفظة',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * حذف محفظة (للمحافظ المخصصة فقط)
     */
    public function destroy($id): JsonResponse
    {
        try {
            $wallet = Wallet::find($id);

            if (!$wallet) {
                return response()->json([
                    'success' => false,
                    'message' => 'المحفظة غير موجودة'
                ], 404);
            }

            // منع حذف المحافظ الافتراضية
            if ($wallet->type === 'default') {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن حذف المحافظ الافتراضية'
                ], 403);
            }

            // التحقق من وجود معاملات
            if ($wallet->transactions()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن حذف محفظة تحتوي على معاملات'
                ], 403);
            }

            $wallet->delete();

            return response()->json([
                'success' => true,
                'message' => 'تم حذف المحفظة بنجاح'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف المحفظة',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * إضافة رصيد للمحفظة
     */
    public function addBalance(Request $request, $id): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'amount' => 'required|numeric|min:0.01',
                'description' => 'nullable|string',
                'order_id' => 'nullable|exists:orders,id'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            $wallet = Wallet::find($id);

            if (!$wallet) {
                return response()->json([
                    'success' => false,
                    'message' => 'المحفظة غير موجودة'
                ], 404);
            }

            $wallet->addBalance(
                $request->amount,
                $request->description,
                $request->order_id
            );

            return response()->json([
                'success' => true,
                'message' => 'تم إضافة الرصيد بنجاح',
                'data' => [
                    'wallet' => $wallet->fresh(),
                    'transaction' => $wallet->transactions()->latest()->first()
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إضافة الرصيد',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * خصم رصيد من المحفظة
     */
    public function deductBalance(Request $request, $id): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'amount' => 'required|numeric|min:0.01',
                'description' => 'nullable|string',
                'order_id' => 'nullable|exists:orders,id'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            $wallet = Wallet::find($id);

            if (!$wallet) {
                return response()->json([
                    'success' => false,
                    'message' => 'المحفظة غير موجودة'
                ], 404);
            }

            $wallet->deductBalance(
                $request->amount,
                $request->description,
                $request->order_id
            );

            return response()->json([
                'success' => true,
                'message' => 'تم خصم الرصيد بنجاح',
                'data' => [
                    'wallet' => $wallet->fresh(),
                    'transaction' => $wallet->transactions()->latest()->first()
                ]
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
     * إنشاء المحافظ الافتراضية
     */
    public function createDefaultWallets(): JsonResponse
    {
        try {
            Wallet::createDefaultWallets();

            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء المحافظ الافتراضية بنجاح',
                'data' => Wallet::default()->get()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إنشاء المحافظ الافتراضية',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * التحويل بين المحافظ
     */
    public function transfer(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'from_wallet_id' => 'required|exists:wallets,id',
                'to_wallet_id' => 'required|exists:wallets,id|different:from_wallet_id',
                'amount' => 'required|numeric|min:0.01',
                'description' => 'nullable|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            $fromWallet = Wallet::find($request->from_wallet_id);
            $toWallet = Wallet::find($request->to_wallet_id);

            if (!$fromWallet->is_active || !$toWallet->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'إحدى المحافظ غير نشطة'
                ], 400);
            }

            $amount = $request->amount;
            $description = $request->description ?? "تحويل من {$fromWallet->name} إلى {$toWallet->name}";

            // خصم من المحفظة المرسلة
            $fromWallet->deductBalance(
                $amount,
                "تحويل إلى {$toWallet->name} - {$description}"
            );

            // إضافة للمحفظة المستقبلة
            $toWallet->addBalance(
                $amount,
                "تحويل من {$fromWallet->name} - {$description}"
            );

            return response()->json([
                'success' => true,
                'message' => 'تم التحويل بنجاح',
                'data' => [
                    'transfer_amount' => $amount,
                    'from_wallet' => [
                        'id' => $fromWallet->id,
                        'name' => $fromWallet->name,
                        'balance_after' => $fromWallet->fresh()->balance
                    ],
                    'to_wallet' => [
                        'id' => $toWallet->id,
                        'name' => $toWallet->name,
                        'balance_after' => $toWallet->fresh()->balance
                    ],
                    'description' => $description
                ]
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
     * عرض معاملات محفظة محددة
     */
    public function transactions(Request $request, $id): JsonResponse
    {
        try {
            $wallet = Wallet::find($id);

            if (!$wallet) {
                return response()->json([
                    'success' => false,
                    'message' => 'المحفظة غير موجودة'
                ], 404);
            }

            $perPage = $request->get('per_page', 15);
            $type = $request->get('type'); // credit, debit
            $startDate = $request->get('start_date');
            $endDate = $request->get('end_date');

            $query = $wallet->transactions()->with(['externalBill', 'order']);

            // فلترة حسب النوع
            if ($type) {
                $query->where('type', $type);
            }

            // فلترة حسب التاريخ
            if ($startDate && $endDate) {
                $query->inDateRange($startDate, $endDate);
            }

            $transactions = $query->orderBy('created_at', 'desc')->paginate($perPage);

            return response()->json([
                'success' => true,
                'message' => 'تم جلب معاملات المحفظة بنجاح',
                'data' => [
                    'wallet' => $wallet->only(['id', 'name', 'balance', 'currency']),
                    'transactions' => $transactions->items()
                ],
                'pagination' => [
                    'current_page' => $transactions->currentPage(),
                    'last_page' => $transactions->lastPage(),
                    'per_page' => $transactions->perPage(),
                    'total' => $transactions->total()
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب معاملات المحفظة',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * إحصائيات عامة للمحافظ
     */
    public function statistics(Request $request): JsonResponse
    {
        try {
            $startDate = $request->get('start_date');
            $endDate = $request->get('end_date');

            $wallets = Wallet::active()->get();
            $statistics = [];

            foreach ($wallets as $wallet) {
                $walletStats = $wallet->getStatistics($startDate, $endDate);
                $statistics[] = [
                    'wallet' => $wallet->only(['id', 'name', 'type', 'balance', 'currency']),
                    'statistics' => $walletStats
                ];
            }

            $totalBalance = $wallets->sum('balance');
            $totalTransactions = WalletTransaction::when($startDate && $endDate, function($query) use ($startDate, $endDate) {
                return $query->inDateRange($startDate, $endDate);
            })->count();

            return response()->json([
                'success' => true,
                'message' => 'تم جلب الإحصائيات بنجاح',
                'data' => [
                    'overall_statistics' => [
                        'total_wallets' => $wallets->count(),
                        'total_balance' => $totalBalance,
                        'total_transactions' => $totalTransactions
                    ],
                    'wallet_statistics' => $statistics
                ]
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
