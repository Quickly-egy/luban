<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PermissionController extends Controller
{
    public function index()
    {
        $permissions = Permission::with('roles')->get()->map(function($permission) {
            return [
                'id' => $permission->id,
                'name' => $permission->name,
                'roles' => $permission->roles->map(function($role) {
                    return [
                        'id' => $role->id,
                        'name' => $role->name,
                        'page' => $role->page
                    ];
                })
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $permissions
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:permissions,name',
            'roles' => 'required|array',
            'roles.*' => 'exists:roles,id'
        ]);

        try {
            DB::beginTransaction();

            $permission = Permission::create([
                'name' => $request->name
            ]);

            // Attach roles to the permission
            $permission->roles()->attach($request->roles);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Permission created successfully',
                'data' => [
                    'permission' => [
                        'id' => $permission->id,
                        'name' => $permission->name,
                        'roles' => $permission->roles->map(function($role) {
                            return [
                                'id' => $role->id,
                                'name' => $role->name,
                                'page' => $role->page
                            ];
                        })
                    ]
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create permission',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show(Permission $permission)
    {
        $permission->load('roles');
        
        return response()->json([
            'status' => 'success',
            'data' => [
                'permission' => [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'roles' => $permission->roles->map(function($role) {
                        return [
                            'id' => $role->id,
                            'name' => $role->name,
                            'page' => $role->page
                        ];
                    })
                ]
            ]
        ]);
    }

    public function update(Request $request, Permission $permission)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:permissions,name,' . $permission->id,
            'roles' => 'required|array',
            'roles.*' => 'exists:roles,id'
        ]);

        try {
            DB::beginTransaction();

            $permission->update([
                'name' => $request->name
            ]);

            // Sync roles
            $permission->roles()->sync($request->roles);

            DB::commit();

            $permission->load('roles');

            return response()->json([
                'status' => 'success',
                'message' => 'Permission updated successfully',
                'data' => [
                    'permission' => [
                        'id' => $permission->id,
                        'name' => $permission->name,
                        'roles' => $permission->roles->map(function($role) {
                            return [
                                'id' => $role->id,
                                'name' => $role->name,
                                'page' => $role->page
                            ];
                        })
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update permission',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy(Permission $permission)
    {
        try {
            DB::beginTransaction();
            
            // Detach all roles first
            $permission->roles()->detach();
            
            // Delete the permission
            $permission->delete();

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Permission deleted successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete permission',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
