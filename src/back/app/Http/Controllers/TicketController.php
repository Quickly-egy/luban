<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\Client;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class TicketController extends Controller
{
    /**
     * عرض قائمة التذاكر
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 15);
            $status = $request->get('status');
            $priority = $request->get('priority');
            $clientId = $request->get('client_id');
            $assignedTo = $request->get('assigned_to');
            $search = $request->get('search');

            $query = Ticket::with(['client', 'assignedTo', 'latestMessage'])
                           ->withCount('messages');

            // الفلترة حسب العميل إذا كان المستخدم عميل
            $user = Auth::user();
            if ($user instanceof Client) {
                $query->forClient($user->id);
            }

            // تطبيق الفلاتر
            if ($status) {
                $query->byStatus($status);
            }

            if ($priority) {
                $query->byPriority($priority);
            }

            if ($clientId && !($user instanceof Client)) {
                $query->forClient($clientId);
            }

            if ($assignedTo) {
                $query->assignedTo($assignedTo);
            }

            // البحث
            if ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('subject', 'like', "%{$search}%")
                      ->orWhere('ticket_number', 'like', "%{$search}%")
                      ->orWhere('initial_message', 'like', "%{$search}%");
                });
            }

            $tickets = $query->orderBy('last_reply_at', 'desc')
                            ->paginate($perPage);

            return response()->json([
                'success' => true,
                'message' => 'تم جلب التذاكر بنجاح',
                'data' => $tickets
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في جلب التذاكر',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * إنشاء تذكرة جديدة
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'subject' => 'required|string|max:255',
                'message' => 'required|string',
                'priority' => 'nullable|in:low,medium,high,urgent',
                'attachments.*' => 'nullable|file|max:10240|mimes:jpg,jpeg,png,pdf,doc,docx,txt'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'خطأ في البيانات المدخلة',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = Auth::user();
            
            DB::beginTransaction();

            // إنشاء التذكرة
            $ticket = Ticket::create([
                'subject' => $request->subject,
                'initial_message' => $request->message,
                'priority' => $request->get('priority', 'medium'),
                'client_id' => $user->id
            ]);

            // إنشاء الرسالة الأولى
            $attachments = [];
            if ($request->hasFile('attachments')) {
                $attachments = TicketMessage::storeAttachments($request->file('attachments'));
            }

            $message = TicketMessage::create([
                'ticket_id' => $ticket->id,
                'message' => $request->message,
                'sender_type' => 'client',
                'sender_id' => $user->id,
                'attachments' => $attachments
            ]);

            DB::commit();

            $ticket->load(['client', 'messages']);

            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء التذكرة بنجاح',
                'data' => $ticket
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'خطأ في إنشاء التذكرة',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * عرض تفاصيل تذكرة
     */
    public function show(Request $request, $id): JsonResponse
    {
        try {
            $ticket = Ticket::with(['client', 'assignedTo', 'messages' => function($query) {
                $query->orderBy('created_at', 'asc');
            }])->findOrFail($id);

            $user = Auth::user();
            
            // التحقق من الصلاحية - مع تحويل نوع البيانات للتأكد من المقارنة الصحيحة
            if ($user instanceof Client && (int)$ticket->client_id !== (int)$user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بعرض هذه التذكرة'
                ], 403);
            }

            // تحديث حالة القراءة
            if ($user instanceof Client) {
                $ticket->messages()
                       ->where('sender_type', 'admin')
                       ->whereNull('read_at')
                       ->update(['read_at' => now()]);
            } elseif ($user instanceof Admin) {
                $ticket->messages()
                       ->where('sender_type', 'client')
                       ->whereNull('read_at')
                       ->update(['read_at' => now()]);
            }

            return response()->json([
                'success' => true,
                'message' => 'تم جلب تفاصيل التذكرة بنجاح',
                'data' => $ticket
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في جلب التذكرة',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * إضافة رد على التذكرة
     */
    public function addMessage(Request $request, $id): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'message' => 'required|string',
                'is_internal_note' => 'nullable|boolean',
                'attachments.*' => 'nullable|file|max:10240|mimes:jpg,jpeg,png,pdf,doc,docx,txt'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'خطأ في البيانات المدخلة',
                    'errors' => $validator->errors()
                ], 422);
            }

            // محاولة العثور على التذكرة
            $ticket = Ticket::find($id);
            if (!$ticket) {
                return response()->json([
                    'success' => false,
                    'message' => 'التذكرة غير موجودة',
                    'error' => "Ticket ID {$id} not found"
                ], 404);
            }

            $user = Auth::user();

            // التحقق من الصلاحية - مع تحويل نوع البيانات للتأكد من المقارنة الصحيحة
            if ($user instanceof Client && (int)$ticket->client_id !== (int)$user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بالرد على هذه التذكرة',
                    'debug' => [
                        'user_id' => $user->id,
                        'user_id_type' => gettype($user->id),
                        'ticket_client_id' => $ticket->client_id,
                        'ticket_client_id_type' => gettype($ticket->client_id),
                        'user_type' => 'client',
                        'comparison_result' => ($ticket->client_id == $user->id ? 'loose_equal' : 'not_equal'),
                        'strict_comparison_result' => ($ticket->client_id === $user->id ? 'strict_equal' : 'not_strict_equal'),
                        'cast_comparison_result' => ((int)$ticket->client_id === (int)$user->id ? 'cast_equal' : 'cast_not_equal')
                    ]
                ], 403);
            }

            // التحقق من حالة التذكرة
            if ($ticket->status === 'closed') {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن الرد على تذكرة مغلقة'
                ], 422);
            }

            DB::beginTransaction();

            // رفع الملفات
            $attachments = [];
            if ($request->hasFile('attachments')) {
                $attachments = TicketMessage::storeAttachments($request->file('attachments'));
            }

            // إنشاء الرسالة
            $senderType = $user instanceof Client ? 'client' : 'admin';
            $isInternalNote = $request->get('is_internal_note', false) && $senderType === 'admin';

            $message = TicketMessage::create([
                'ticket_id' => $ticket->id,
                'message' => $request->message,
                'sender_type' => $senderType,
                'sender_id' => $user->id,
                'attachments' => $attachments,
                'is_internal_note' => $isInternalNote
            ]);

            // تحديث حالة التذكرة إذا لزم الأمر
            if ($senderType === 'admin' && !$isInternalNote && $ticket->status === 'open') {
                $ticket->update(['status' => 'in_progress']);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'تم إضافة الرد بنجاح',
                'data' => $message
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'خطأ في إضافة الرد',
                'error' => $e->getMessage(),
                'debug' => [
                    'ticket_id' => $id,
                    'user_authenticated' => Auth::check(),
                    'user_id' => Auth::id(),
                    'exception_line' => $e->getLine(),
                    'exception_file' => $e->getFile()
                ]
            ], 500);
        }
    }

    /**
     * تحديث حالة التذكرة
     */
    public function updateStatus(Request $request, $id): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'status' => 'required|in:open,in_progress,resolved,closed',
                'assigned_to' => 'nullable|exists:admins,id'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'خطأ في البيانات المدخلة',
                    'errors' => $validator->errors()
                ], 422);
            }

            $ticket = Ticket::findOrFail($id);
            $user = Auth::user();

            // التحقق من الصلاحية
            if ($user instanceof Client) {
                // العميل يمكنه فقط إغلاق التذكرة إذا كانت محلولة
                if (!($request->status === 'closed' && $ticket->status === 'resolved')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'غير مصرح لك بتغيير حالة هذه التذكرة'
                    ], 403);
                }
            }

            $updateData = ['status' => $request->status];
            
            if ($request->has('assigned_to') && $user instanceof Admin) {
                $updateData['assigned_to'] = $request->assigned_to;
            }

            $ticket->update($updateData);

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث حالة التذكرة بنجاح',
                'data' => $ticket->fresh(['client', 'assignedTo'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في تحديث حالة التذكرة',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * حذف رسالة
     */
    public function deleteMessage($ticketId, $messageId): JsonResponse
    {
        try {
            $message = TicketMessage::where('ticket_id', $ticketId)
                                  ->findOrFail($messageId);
            
            $user = Auth::user();
            $userType = $user instanceof Client ? 'client' : 'admin';

            if (!$message->canBeDeletedBy($userType, $user->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بحذف هذه الرسالة'
                ], 403);
            }

            $message->delete();

            return response()->json([
                'success' => true,
                'message' => 'تم حذف الرسالة بنجاح'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في حذف الرسالة',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * تحميل ملف مرفق
     */
    public function downloadAttachment($messageId, $fileName): JsonResponse
    {
        try {
            $message = TicketMessage::findOrFail($messageId);
            $user = Auth::user();

            // التحقق من الصلاحية
            if ($user instanceof Client && (int)$message->ticket->client_id !== (int)$user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بتحميل هذا الملف'
                ], 403);
            }

            if (!$message->attachments) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا توجد ملفات مرفقة'
                ], 404);
            }

            $attachment = collect($message->attachments)->firstWhere('name', $fileName);
            
            if (!$attachment) {
                return response()->json([
                    'success' => false,
                    'message' => 'الملف غير موجود'
                ], 404);
            }

            if (!Storage::disk('public')->exists($attachment['path'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'الملف غير موجود على الخادم'
                ], 404);
            }

            return Storage::disk('public')->download($attachment['path'], $attachment['name']);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في تحميل الملف',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * إحصائيات التذاكر
     */
    public function statistics(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $clientId = $request->get('client_id');

            $baseQuery = Ticket::query();

            // تطبيق فلتر العميل
            if ($user instanceof Client) {
                $baseQuery->forClient($user->id);
            } elseif ($clientId) {
                $baseQuery->forClient($clientId);
            }

            $statistics = [
                'total_tickets' => $baseQuery->count(),
                'open_tickets' => (clone $baseQuery)->open()->count(),
                'in_progress_tickets' => (clone $baseQuery)->inProgress()->count(),
                'resolved_tickets' => (clone $baseQuery)->resolved()->count(),
                'closed_tickets' => (clone $baseQuery)->closed()->count(),
                'overdue_tickets' => (clone $baseQuery)->overdue()->count(),
                'priority_stats' => [
                    'urgent' => (clone $baseQuery)->byPriority('urgent')->count(),
                    'high' => (clone $baseQuery)->byPriority('high')->count(),
                    'medium' => (clone $baseQuery)->byPriority('medium')->count(),
                    'low' => (clone $baseQuery)->byPriority('low')->count(),
                ],
                'response_time' => $this->calculateAverageResponseTime($baseQuery),
                'resolution_time' => $this->calculateAverageResolutionTime($baseQuery)
            ];

            // إحصائيات إضافية للأدمن
            if ($user instanceof Admin) {
                $statistics['unassigned_tickets'] = Ticket::query()->unassigned()->count();
                $statistics['my_assigned_tickets'] = Ticket::query()->assignedTo($user->id)->count();
            }

            return response()->json([
                'success' => true,
                'message' => 'تم جلب الإحصائيات بنجاح',
                'data' => $statistics
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في جلب الإحصائيات',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * حساب متوسط وقت الاستجابة
     */
    private function calculateAverageResponseTime($query): float
    {
        $tickets = $query->with(['messages' => function($q) {
            $q->where('sender_type', 'admin')
              ->where('is_internal_note', false)
              ->orderBy('created_at', 'asc');
        }])->get();

        $responseTimes = [];

        foreach ($tickets as $ticket) {
            $firstAdminMessage = $ticket->messages->first();
            if ($firstAdminMessage) {
                $responseTime = $ticket->created_at->diffInHours($firstAdminMessage->created_at);
                $responseTimes[] = $responseTime;
            }
        }

        return count($responseTimes) > 0 ? array_sum($responseTimes) / count($responseTimes) : 0;
    }

    /**
     * حساب متوسط وقت الحل
     */
    private function calculateAverageResolutionTime($query): float
    {
        $resolvedTickets = $query->whereIn('status', ['resolved', 'closed'])->get();
        $resolutionTimes = [];

        foreach ($resolvedTickets as $ticket) {
            $resolutionTime = $ticket->created_at->diffInHours($ticket->updated_at);
            $resolutionTimes[] = $resolutionTime;
        }

        return count($resolutionTimes) > 0 ? array_sum($resolutionTimes) / count($resolutionTimes) : 0;
    }

    /**
     * جلب قائمة العملاء (للأدمن فقط)
     */
    public function getClients(): JsonResponse
    {
        try {
            $user = Auth::user();
            
            if (!($user instanceof Admin)) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بعرض هذه البيانات'
                ], 403);
            }

            $clients = Client::select('id', 'first_name', 'last_name', 'email', 'phone', 'status')
                            ->withCount([
                                'tickets as total_tickets_count',
                                'tickets as open_tickets_count' => function($query) {
                                    $query->whereNotIn('status', ['closed', 'resolved']);
                                }
                            ])
                            ->orderBy('first_name')
                            ->get()
                            ->map(function($client) {
                                return [
                                    'id' => $client->id,
                                    'first_name' => $client->first_name,
                                    'last_name' => $client->last_name,
                                    'full_name' => $client->first_name . ' ' . $client->last_name,
                                    'email' => $client->email,
                                    'phone' => $client->phone,
                                    'status' => $client->status,
                                    'status_text' => $client->status === 'active' ? 'نشط' : 'غير نشط',
                                    'total_tickets_count' => $client->total_tickets_count,
                                    'open_tickets_count' => $client->open_tickets_count
                                ];
                            });

            return response()->json([
                'success' => true,
                'message' => 'تم جلب قائمة العملاء بنجاح',
                'data' => $clients
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في جلب قائمة العملاء',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * جلب قائمة الأدمن (للأدمن فقط)
     */
    public function getAdmins(): JsonResponse
    {
        try {
            $user = Auth::user();
            
            if (!($user instanceof Admin)) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بعرض هذه البيانات'
                ], 403);
            }

            $admins = Admin::select('id', 'name', 'email', 'phone', 'status', 'two_factor_enabled')
                          ->withCount(['assignedTickets as active_tickets_count' => function($query) {
                              $query->whereNotIn('status', ['closed']);
                          }])
                          ->orderBy('name')
                          ->get()
                          ->map(function($admin) {
                              return [
                                  'id' => $admin->id,
                                  'name' => $admin->name,
                                  'email' => $admin->email,
                                  'phone' => $admin->phone,
                                  'status' => $admin->status,
                                  'status_text' => $admin->status === 'active' ? 'نشط' : 'غير نشط',
                                  'two_factor_enabled' => (bool) $admin->two_factor_enabled,
                                  'two_factor_status' => $admin->two_factor_enabled ? 'مفعل' : 'غير مفعل',
                                  'active_tickets_count' => $admin->active_tickets_count
                              ];
                          });

            return response()->json([
                'success' => true,
                'message' => 'تم جلب قائمة الأدمن بنجاح',
                'data' => $admins
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في جلب قائمة الأدمن',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
