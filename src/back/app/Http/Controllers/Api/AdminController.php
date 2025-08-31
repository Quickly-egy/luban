<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    public function index()
    {
        $admins = Admin::with(['roles.permissions'])->get()->map(function($admin) {
            return [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'phone' => $admin->phone,
                'country' => $admin->country,
                'status' => $admin->status,
                'two_factor_enabled' => (bool) $admin->two_factor_enabled,
                'two_factor_status' => $admin->two_factor_enabled ? 'مفعل' : 'غير مفعل',
                'roles' => $admin->roles->map(function($role) {
                    return [
                        'id' => $role->id,
                        'name' => $role->name,
                        'page' => $role->page,
                        'permissions' => $role->permissions->map(function($permission) {
                            return [
                                'id' => $permission->id,
                                'name' => $permission->name
                            ];
                        })
                    ];
                })
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $admins
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:admins',
            'password' => 'required|string|min:8',
            'phone' => 'nullable|string|max:20',
            'country' => 'nullable|string|max:100',
            'status' => 'nullable|in:active,inactive',
            'permission_id' => 'required|exists:permissions,id'
        ]);

        try {
            DB::beginTransaction();

            // Create admin
            $admin = Admin::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'phone' => $request->phone,
                'country' => $request->country,
                'status' => $request->status ?? 'active',
            ]);

            // Get permission with its roles
            $permission = Permission::with('roles')->findOrFail($request->permission_id);
            
            // Get role IDs from the permission
            $roleIds = $permission->roles->pluck('id')->toArray();
            
            // Attach roles to admin
            $admin->roles()->attach($roleIds);

            // Log activity
            AdminActivityController::logActivity(
                request()->user(),
                'create',
                'admin',
                $admin->id,
                null,
                [
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'phone' => $admin->phone,
                    'country' => $admin->country,
                    'status' => $admin->status,
                    'roles' => $roleIds
                ]
            );

            DB::commit();

            // Load admin with roles and their permissions
            $admin->load(['roles.permissions']);

            return response()->json([
                'status' => 'success',
                'message' => 'Admin created successfully',
                'data' => [
                    'admin' => [
                        'id' => $admin->id,
                        'name' => $admin->name,
                        'email' => $admin->email,
                        'phone' => $admin->phone,
                        'country' => $admin->country,
                        'status' => $admin->status,
                        'roles' => $admin->roles->map(function($role) {
                            return [
                                'id' => $role->id,
                                'name' => $role->name,
                                'page' => $role->page,
                                'permissions' => $role->permissions->map(function($permission) {
                                    return [
                                        'id' => $permission->id,
                                        'name' => $permission->name
                                    ];
                                })
                            ];
                        })
                    ]
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create admin',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show(Admin $admin)
    {
        $admin->load(['roles.permissions']);
        
        return response()->json([
            'status' => 'success',
            'data' => [
                'admin' => [
                    'id' => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'phone' => $admin->phone,
                    'country' => $admin->country,
                    'status' => $admin->status,
                    'two_factor_enabled' => (bool) $admin->two_factor_enabled,
                    'two_factor_status' => $admin->two_factor_enabled ? 'مفعل' : 'غير مفعل',
                    'roles' => $admin->roles->map(function($role) {
                        return [
                            'id' => $role->id,
                            'name' => $role->name,
                            'page' => $role->page,
                            'permissions' => $role->permissions->map(function($permission) {
                                return [
                                    'id' => $permission->id,
                                    'name' => $permission->name
                                ];
                            })
                        ];
                    })
                ]
            ]
        ]);
    }

    public function update(Request $request, Admin $admin)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:admins,email,' . $admin->id,
            'password' => 'sometimes|string|min:8',
            'phone' => 'nullable|string|max:20',
            'country' => 'nullable|string|max:100',
            'status' => 'nullable|in:active,inactive',
            'permission_id' => 'required|exists:permissions,id'
        ]);

        try {
            DB::beginTransaction();

            $oldValues = [
                'name' => $admin->name,
                'email' => $admin->email,
                'phone' => $admin->phone,
                'country' => $admin->country,
                'status' => $admin->status,
                'roles' => $admin->roles()->pluck('roles.id')->toArray()
            ];

            $admin->update([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password ? Hash::make($request->password) : $admin->password,
                'phone' => $request->phone,
                'country' => $request->country,
                'status' => $request->status ?? $admin->status,
            ]);

            // Get permission with its roles
            $permission = Permission::with('roles')->findOrFail($request->permission_id);
            
            // Get role IDs from the permission
            $roleIds = $permission->roles->pluck('id')->toArray();
            
            // Sync roles to admin
            $admin->roles()->sync($roleIds);

            // Log activity
            AdminActivityController::logActivity(
                request()->user(),
                'update',
                'admin',
                $admin->id,
                $oldValues,
                [
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'phone' => $admin->phone,
                    'country' => $admin->country,
                    'status' => $admin->status,
                    'roles' => $roleIds
                ]
            );

            DB::commit();

            // Load admin with roles and their permissions
            $admin->load(['roles.permissions']);

            return response()->json([
                'status' => 'success',
                'message' => 'Admin updated successfully',
                'data' => [
                    'admin' => [
                        'id' => $admin->id,
                        'name' => $admin->name,
                        'email' => $admin->email,
                        'phone' => $admin->phone,
                        'country' => $admin->country,
                        'status' => $admin->status,
                        'roles' => $admin->roles->map(function($role) {
                            return [
                                'id' => $role->id,
                                'name' => $role->name,
                                'page' => $role->page,
                                'permissions' => $role->permissions->map(function($permission) {
                                    return [
                                        'id' => $permission->id,
                                        'name' => $permission->name
                                    ];
                                })
                            ];
                        })
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update admin',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy(Admin $admin)
    {
        try {
            DB::beginTransaction();

            $oldValues = [
                'name' => $admin->name,
                'email' => $admin->email,
                'phone' => $admin->phone,
                'country' => $admin->country,
                'status' => $admin->status,
                'roles' => $admin->roles()->pluck('roles.id')->toArray()
            ];

            // Detach all roles first
            $admin->roles()->detach();
            
            // Delete the admin
            $admin->delete();

            // Log activity
            AdminActivityController::logActivity(
                request()->user(),
                'delete',
                'admin',
                $admin->id,
                $oldValues,
                null
            );

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Admin deleted successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete admin',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function toggleStatus(Admin $admin)
    {
        try {
            DB::beginTransaction();

            $oldStatus = $admin->status;
            $newStatus = $oldStatus === 'active' ? 'inactive' : 'active';
            
            $admin->update([
                'status' => $newStatus
            ]);

            // Log activity
            AdminActivityController::logActivity(
                request()->user(),
                'toggle_status',
                'admin',
                $admin->id,
                ['status' => $oldStatus],
                ['status' => $newStatus]
            );

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Admin status updated successfully',
                'data' => [
                    'admin' => [
                        'id' => $admin->id,
                        'name' => $admin->name,
                        'email' => $admin->email,
                        'phone' => $admin->phone,
                        'country' => $admin->country,
                        'status' => $admin->status
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update admin status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function resetPassword(Request $request, Admin $admin)
    {
        $request->validate([
            'new_password' => ['required', 'confirmed', Password::min(8)
                ->mixedCase()
                ->numbers()
                ->symbols()
            ],
        ]);

        try {
            DB::beginTransaction();

            $admin->update([
                'password' => Hash::make($request->new_password)
            ]);

            // Log activity
            AdminActivityController::logActivity(
                request()->user(),
                'reset_password',
                'admin',
                $admin->id,
                null,
                ['password' => 'Password has been reset']
            );

            // إلغاء جميع التوكنز القديمة للأمان
            $admin->tokens()->delete();

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'تم تغيير كلمة المرور بنجاح',
                'data' => [
                    'admin_id' => $admin->id,
                    'admin_name' => $admin->name,
                    'admin_email' => $admin->email
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'حدث خطأ أثناء تغيير كلمة المرور'
            ], 500);
        }
    }
}
