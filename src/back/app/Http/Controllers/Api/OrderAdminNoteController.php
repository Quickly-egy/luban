<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderAdminNote;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class OrderAdminNoteController extends Controller
{
    /**
     * إضافة ملاحظة إدمن جديدة على طلب
     * 
     * @param Request $request
     * @param int $orderId
     * @return JsonResponse
     */
    public function store(Request $request, int $orderId): JsonResponse
    {
        try {
            // التحقق من وجود الطلب
            $order = Order::find($orderId);
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'الطلب غير موجود'
                ], 404);
            }

            // التحقق من صحة البيانات
            $validator = Validator::make($request->all(), [
                'note' => 'required|string|max:2000',
                'type' => 'required|in:general,important,warning,status_change',
                'visibility' => 'required|in:internal,client_visible',
                'admin_id' => 'required|exists:admins,id'
            ], [
                'note.required' => 'نص الملاحظة مطلوب',
                'note.max' => 'نص الملاحظة يجب أن يكون أقل من 2000 حرف',
                'type.required' => 'نوع الملاحظة مطلوب',
                'type.in' => 'نوع الملاحظة غير صحيح',
                'visibility.required' => 'نوع الرؤية مطلوب',
                'visibility.in' => 'نوع الرؤية غير صحيح',
                'admin_id.required' => 'معرف الإدمن مطلوب',
                'admin_id.exists' => 'الإدمن غير موجود'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            // التحقق من وجود الإدمن وأنه نشط
            $admin = Admin::find($request->admin_id);
            if (!$admin || !$admin->isActive()) {
                return response()->json([
                    'success' => false,
                    'message' => 'الإدمن غير موجود أو غير مفعل'
                ], 404);
            }

            // إنشاء الملاحظة
            $adminNote = OrderAdminNote::create([
                'order_id' => $orderId,
                'admin_id' => $request->admin_id,
                'note' => $request->note,
                'type' => $request->type,
                'visibility' => $request->visibility
            ]);

            // تحميل بيانات الإدمن مع الملاحظة
            $adminNote->load('admin:id,name,email');

            return response()->json([
                'success' => true,
                'message' => 'تم إضافة الملاحظة بنجاح',
                'data' => [
                    'admin_note' => [
                        'id' => $adminNote->id,
                        'note' => $adminNote->note,
                        'type' => $adminNote->type,
                        'type_label' => OrderAdminNote::getTypes()[$adminNote->type],
                        'visibility' => $adminNote->visibility,
                        'visibility_label' => OrderAdminNote::getVisibilityTypes()[$adminNote->visibility],
                        'admin' => [
                            'id' => $adminNote->admin->id,
                            'name' => $adminNote->admin->name,
                            'email' => $adminNote->admin->email
                        ],
                        'created_at' => $adminNote->created_at->format('Y-m-d H:i:s'),
                        'formatted_date' => $adminNote->created_at->diffForHumans()
                    ]
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إضافة الملاحظة',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * عرض جميع ملاحظات الإدمن لطلب محدد
     * 
     * @param Request $request
     * @param int $orderId
     * @return JsonResponse
     */
    public function index(Request $request, int $orderId): JsonResponse
    {
        try {
            // التحقق من وجود الطلب
            $order = Order::find($orderId);
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'الطلب غير موجود'
                ], 404);
            }

            // الحصول على معايير التصفية
            $visibility = $request->get('visibility', 'all'); // all, internal, client_visible
            $type = $request->get('type', 'all'); // all, general, important, warning, status_change
            $adminId = $request->get('admin_id');

            // بناء الاستعلام
            $query = OrderAdminNote::with('admin:id,name,email')
                ->where('order_id', $orderId);

            // تصفية حسب الرؤية
            if ($visibility !== 'all') {
                $query->where('visibility', $visibility);
            }

            // تصفية حسب النوع
            if ($type !== 'all') {
                $query->where('type', $type);
            }

            // تصفية حسب الإدمن
            if ($adminId) {
                $query->where('admin_id', $adminId);
            }

            // الترتيب
            $sortBy = $request->get('sort_by', 'created_at');
            $sortDirection = $request->get('sort_direction', 'desc');
            
            $validSortFields = ['id', 'type', 'visibility', 'created_at'];
            if (in_array($sortBy, $validSortFields)) {
                $query->orderBy($sortBy, $sortDirection);
            }

            // تنفيذ الاستعلام
            $adminNotes = $query->get();

            // تحضير البيانات للإرجاع
            $notesData = $adminNotes->map(function ($note) {
                return [
                    'id' => $note->id,
                    'note' => $note->note,
                    'type' => $note->type,
                    'type_label' => OrderAdminNote::getTypes()[$note->type],
                    'visibility' => $note->visibility,
                    'visibility_label' => OrderAdminNote::getVisibilityTypes()[$note->visibility],
                    'admin' => [
                        'id' => $note->admin->id,
                        'name' => $note->admin->name,
                        'email' => $note->admin->email
                    ],
                    'created_at' => $note->created_at->format('Y-m-d H:i:s'),
                    'formatted_date' => $note->created_at->diffForHumans()
                ];
            });

            // إحصائيات الملاحظات
            $statistics = [
                'total_count' => $adminNotes->count(),
                'by_type' => [
                    'general' => $adminNotes->where('type', 'general')->count(),
                    'important' => $adminNotes->where('type', 'important')->count(),
                    'warning' => $adminNotes->where('type', 'warning')->count(),
                    'status_change' => $adminNotes->where('type', 'status_change')->count()
                ],
                'by_visibility' => [
                    'internal' => $adminNotes->where('visibility', 'internal')->count(),
                    'client_visible' => $adminNotes->where('visibility', 'client_visible')->count()
                ]
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'order' => [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'status' => $order->status
                    ],
                    'admin_notes' => $notesData,
                    'statistics' => $statistics,
                    'filters' => [
                        'visibility' => $visibility,
                        'type' => $type,
                        'admin_id' => $adminId
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب الملاحظات',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * عرض ملاحظة إدمن محددة
     * 
     * @param int $orderId
     * @param int $noteId
     * @return JsonResponse
     */
    public function show(int $orderId, int $noteId): JsonResponse
    {
        try {
            // التحقق من وجود الطلب
            $order = Order::find($orderId);
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'الطلب غير موجود'
                ], 404);
            }

            // البحث عن الملاحظة
            $adminNote = OrderAdminNote::with('admin:id,name,email')
                ->where('order_id', $orderId)
                ->where('id', $noteId)
                ->first();

            if (!$adminNote) {
                return response()->json([
                    'success' => false,
                    'message' => 'الملاحظة غير موجودة'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'admin_note' => [
                        'id' => $adminNote->id,
                        'note' => $adminNote->note,
                        'type' => $adminNote->type,
                        'type_label' => OrderAdminNote::getTypes()[$adminNote->type],
                        'visibility' => $adminNote->visibility,
                        'visibility_label' => OrderAdminNote::getVisibilityTypes()[$adminNote->visibility],
                        'admin' => [
                            'id' => $adminNote->admin->id,
                            'name' => $adminNote->admin->name,
                            'email' => $adminNote->admin->email
                        ],
                        'order' => [
                            'id' => $order->id,
                            'order_number' => $order->order_number,
                            'status' => $order->status
                        ],
                        'created_at' => $adminNote->created_at->format('Y-m-d H:i:s'),
                        'updated_at' => $adminNote->updated_at->format('Y-m-d H:i:s'),
                        'formatted_date' => $adminNote->created_at->diffForHumans()
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب الملاحظة',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * تحديث ملاحظة إدمن موجودة
     * 
     * @param Request $request
     * @param int $orderId
     * @param int $noteId
     * @return JsonResponse
     */
    public function update(Request $request, int $orderId, int $noteId): JsonResponse
    {
        try {
            // التحقق من وجود الطلب
            $order = Order::find($orderId);
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'الطلب غير موجود'
                ], 404);
            }

            // البحث عن الملاحظة
            $adminNote = OrderAdminNote::where('order_id', $orderId)
                ->where('id', $noteId)
                ->first();

            if (!$adminNote) {
                return response()->json([
                    'success' => false,
                    'message' => 'الملاحظة غير موجودة'
                ], 404);
            }

            // التحقق من صحة البيانات
            $validator = Validator::make($request->all(), [
                'note' => 'sometimes|required|string|max:2000',
                'type' => 'sometimes|required|in:general,important,warning,status_change',
                'visibility' => 'sometimes|required|in:internal,client_visible'
            ], [
                'note.required' => 'نص الملاحظة مطلوب',
                'note.max' => 'نص الملاحظة يجب أن يكون أقل من 2000 حرف',
                'type.required' => 'نوع الملاحظة مطلوب',
                'type.in' => 'نوع الملاحظة غير صحيح',
                'visibility.required' => 'نوع الرؤية مطلوب',
                'visibility.in' => 'نوع الرؤية غير صحيح'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }

            // تحديث الملاحظة
            $adminNote->update($request->only(['note', 'type', 'visibility']));

            // تحميل بيانات الإدمن مع الملاحظة المحدثة
            $adminNote->load('admin:id,name,email');

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث الملاحظة بنجاح',
                'data' => [
                    'admin_note' => [
                        'id' => $adminNote->id,
                        'note' => $adminNote->note,
                        'type' => $adminNote->type,
                        'type_label' => OrderAdminNote::getTypes()[$adminNote->type],
                        'visibility' => $adminNote->visibility,
                        'visibility_label' => OrderAdminNote::getVisibilityTypes()[$adminNote->visibility],
                        'admin' => [
                            'id' => $adminNote->admin->id,
                            'name' => $adminNote->admin->name,
                            'email' => $adminNote->admin->email
                        ],
                        'created_at' => $adminNote->created_at->format('Y-m-d H:i:s'),
                        'updated_at' => $adminNote->updated_at->format('Y-m-d H:i:s'),
                        'formatted_date' => $adminNote->created_at->diffForHumans()
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث الملاحظة',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * حذف ملاحظة إدمن
     * 
     * @param int $orderId
     * @param int $noteId
     * @return JsonResponse
     */
    public function destroy(int $orderId, int $noteId): JsonResponse
    {
        try {
            // التحقق من وجود الطلب
            $order = Order::find($orderId);
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'الطلب غير موجود'
                ], 404);
            }

            // البحث عن الملاحظة
            $adminNote = OrderAdminNote::where('order_id', $orderId)
                ->where('id', $noteId)
                ->first();

            if (!$adminNote) {
                return response()->json([
                    'success' => false,
                    'message' => 'الملاحظة غير موجودة'
                ], 404);
            }

            // حذف الملاحظة
            $adminNote->delete();

            return response()->json([
                'success' => true,
                'message' => 'تم حذف الملاحظة بنجاح'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف الملاحظة',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }

    /**
     * الحصول على خيارات الملاحظات المتاحة
     * 
     * @return JsonResponse
     */
    public function getOptions(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'types' => OrderAdminNote::getTypes(),
                'visibility_types' => OrderAdminNote::getVisibilityTypes()
            ]
        ]);
    }

    /**
     * عرض إحصائيات ملاحظات الإدمن لطلب محدد
     * 
     * @param int $orderId
     * @return JsonResponse
     */
    public function statistics(int $orderId): JsonResponse
    {
        try {
            // التحقق من وجود الطلب
            $order = Order::find($orderId);
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'الطلب غير موجود'
                ], 404);
            }

            // جلب جميع ملاحظات الطلب
            $adminNotes = OrderAdminNote::with('admin:id,name')
                ->where('order_id', $orderId)
                ->get();

            // إحصائيات عامة
            $totalCount = $adminNotes->count();
            $typeStats = [];
            $visibilityStats = [];
            $adminStats = [];

            foreach (OrderAdminNote::getTypes() as $type => $label) {
                $typeStats[$type] = [
                    'count' => $adminNotes->where('type', $type)->count(),
                    'label' => $label
                ];
            }

            foreach (OrderAdminNote::getVisibilityTypes() as $visibility => $label) {
                $visibilityStats[$visibility] = [
                    'count' => $adminNotes->where('visibility', $visibility)->count(),
                    'label' => $label
                ];
            }

            // إحصائيات حسب الإدمن
            $adminNotes->groupBy('admin_id')->each(function ($notes, $adminId) use (&$adminStats) {
                $admin = $notes->first()->admin;
                $adminStats[] = [
                    'admin_id' => $adminId,
                    'admin_name' => $admin->name,
                    'notes_count' => $notes->count(),
                    'last_note_date' => $notes->sortByDesc('created_at')->first()->created_at->format('Y-m-d H:i:s')
                ];
            });

            // ترتيب الإدمن حسب عدد الملاحظات
            usort($adminStats, function ($a, $b) {
                return $b['notes_count'] - $a['notes_count'];
            });

            // آخر الملاحظات
            $recentNotes = $adminNotes->sortByDesc('created_at')->take(5)->map(function ($note) {
                return [
                    'id' => $note->id,
                    'note' => substr($note->note, 0, 100) . (strlen($note->note) > 100 ? '...' : ''),
                    'type' => $note->type,
                    'admin_name' => $note->admin->name,
                    'created_at' => $note->created_at->format('Y-m-d H:i:s'),
                    'formatted_date' => $note->created_at->diffForHumans()
                ];
            })->values();

            return response()->json([
                'success' => true,
                'data' => [
                    'order' => [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'status' => $order->status
                    ],
                    'statistics' => [
                        'total_notes' => $totalCount,
                        'by_type' => $typeStats,
                        'by_visibility' => $visibilityStats,
                        'by_admin' => $adminStats,
                        'recent_notes' => $recentNotes
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب الإحصائيات',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي في الخادم'
            ], 500);
        }
    }
} 