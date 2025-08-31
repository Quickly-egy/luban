<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LoginLog;
use Illuminate\Http\Request;

class LoginLogController extends Controller
{
    public function index(Request $request)
    {
        $query = LoginLog::with(['admin:id,name'])
            ->select('id', 'admin_id', 'ip_address', 'device_type', 'login_at')
            ->orderBy('login_at', 'desc');

        // Filter by admin if specified
        if ($request->has('admin_id')) {
            $query->where('admin_id', $request->admin_id);
        }

        // Filter by date range
        if ($request->has('from_date')) {
            $query->whereDate('login_at', '>=', $request->from_date);
        }
        if ($request->has('to_date')) {
            $query->whereDate('login_at', '<=', $request->to_date);
        }

        $logs = $query->paginate(15);

        return response()->json([
            'status' => 'success',
            'data' => $logs->map(function($log) {
                return [
                    'admin_name' => $log->admin->name,
                    'login_date' => $log->login_at->format('Y-m-d'),
                    'login_time' => $log->login_at->format('H:i:s'),
                    'device_type' => $log->device_type,
                    'ip_address' => $log->ip_address
                ];
            }),
            'message' => 'Login logs retrieved successfully'
        ]);
    }

    public function show($id)
    {
        $log = LoginLog::with('admin')->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => $log,
            'message' => 'Login log details retrieved successfully'
        ]);
    }

    public function getAdminLogs($adminId)
    {
        $logs = LoginLog::with(['admin:id,name'])
            ->select('id', 'admin_id', 'ip_address', 'device_type', 'login_at')
            ->where('admin_id', $adminId)
            ->orderBy('login_at', 'desc')
            ->paginate(15);

        return response()->json([
            'status' => 'success',
            'data' => $logs->map(function($log) {
                return [
                    'login_date' => $log->login_at->format('Y-m-d'),
                    'login_time' => $log->login_at->format('H:i:s'),
                    'device_type' => $log->device_type,
                    'ip_address' => $log->ip_address
                ];
            }),
            'message' => 'Admin login logs retrieved successfully'
        ]);
    }
}
