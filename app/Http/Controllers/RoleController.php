<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::where('name', '!=', 'Super Admin')->withCount('permissions')->latest()->paginate(15);
        return view('roles.index', compact('roles'));
    }

    public function create()
    {
        $permissions = Permission::whereNotIn('name', ['manage tenants', 'manage site settings'])->get();
        return view('roles.create', compact('permissions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name', \Illuminate\Validation\Rule::notIn(['Super Admin'])],
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $role = Role::create(['name' => $request->name]);
        $role->syncPermissions($request->permissions ?? []);

        return redirect()->route('roles.index')->with('success', 'Role ban gaya!');
    }

    public function edit(Role $role)
    {
        if ($role->name === 'Super Admin') {
            abort(403);
        }

        $permissions = Permission::whereNotIn('name', ['manage tenants', 'manage site settings'])->get();
        $rolePermissions = $role->permissions->pluck('name')->toArray();
        return view('roles.edit', compact('role', 'permissions', 'rolePermissions'));
    }

    public function update(Request $request, Role $role)
    {
        if ($role->name === 'Super Admin') {
            abort(403);
        }

        $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name,' . $role->id, \Illuminate\Validation\Rule::notIn(['Super Admin'])],
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $role->update(['name' => $request->name]);
        $role->syncPermissions($request->permissions ?? []);

        return redirect()->route('roles.index')->with('success', 'Role update ho gaya!');
    }

    public function destroy(Role $role)
    {
        if (in_array($role->name, ['Super Admin', 'Admin', 'Warehouse Manager', 'Driver', 'Shopkeeper'])) {
            return back()->with('error', 'Default role delete nahi kar sakte!');
        }

        $role->delete();
        return redirect()->route('roles.index')->with('success', 'Role delete ho gaya!');
    }
}