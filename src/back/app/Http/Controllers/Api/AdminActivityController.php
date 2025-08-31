<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use Illuminate\Http\Request;

class AdminActivityController extends Controller
{
    public function index(Request $request)
    {
        $query = AdminActivity::with('admin')
            ->orderBy('created_at', 'desc');

        // Filter by admin if specified
        if ($request->has('admin_id')) {
            $query->where('admin_id', $request->admin_id);
        }

        // Filter by date range
        if ($request->has('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->has('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        // Filter by action type
        if ($request->has('action')) {
            $query->where('action', $request->action);
        }

        // Filter by module
        if ($request->has('module')) {
            $query->where('module', $request->module);
        }

        $activities = $query->paginate(15);

        return response()->json([
            'status' => 'success',
            'data' => $activities->map(function($activity) {
                return [
                    'id' => $activity->id,
                    'admin_name' => $activity->admin->name,
                    'action' => $activity->action,
                    'module' => $activity->module,
                    'details' => [
                        'old_values' => $activity->old_values,
                        'new_values' => $activity->new_values,
                    ],
                    'ip_address' => $activity->ip_address,
                    'user_agent' => $activity->user_agent,
                    'created_at' => $activity->created_at->format('Y-m-d H:i:s')
                ];
            }),
            'message' => 'Admin activities retrieved successfully'
        ]);
    }

    public function getAdminActivities($adminId)
    {
        $activities = AdminActivity::with('admin')
            ->where('admin_id', $adminId)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json([
            'status' => 'success',
            'data' => $activities->map(function($activity) {
                return [
                    'id' => $activity->id,
                    'action' => $activity->action,
                    'module' => $activity->module,
                    'details' => [
                        'old_values' => $activity->old_values,
                        'new_values' => $activity->new_values,
                    ],
                    'ip_address' => $activity->ip_address,
                    'user_agent' => $activity->user_agent,
                    'created_at' => $activity->created_at->format('Y-m-d H:i:s')
                ];
            }),
            'message' => 'Admin activities retrieved successfully'
        ]);
    }

    public static function logActivity($admin, $action, $module, $recordId = null, $oldValues = null, $newValues = null)
    {
        try {
            AdminActivity::create([
                'admin_id' => $admin->id,
                'action' => $action,
                'module' => $module,
                'record_id' => $recordId,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'created_at' => now()
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to log admin activity: ' . $e->getMessage());
        }
    }
}
