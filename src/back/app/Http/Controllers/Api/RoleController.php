<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::all();
        return response()->json(['roles' => $roles]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'page' => 'required|string|max:255',
        ]);

        $role = Role::create($request->all());
        return response()->json(['role' => $role], 201);
    }

    public function show(Role $role)
    {
        return response()->json(['role' => $role]);
    }

    public function update(Request $request, Role $role)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'page' => 'required|string|max:255',
        ]);

        $role->update($request->all());
        return response()->json(['role' => $role]);
    }

    public function destroy(Role $role)
    {
        $role->delete();
        return response()->json(null, 204);
    }
}
