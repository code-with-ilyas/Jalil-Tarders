<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /**
     * Tenant Admin ko sirf system roles (tenant_id null) aur apne tenant ke
     * roles nazar aate hain. Super Admin sab roles manage karta hai.
     */
    private function visibleRolesQuery()
    {
        $auth = auth()->user();

        return Role::where('name', '!=', 'Super Admin')
            ->when(!$auth->isSuperAdmin(), fn ($q) => $q->where(
                fn ($sub) => $sub->whereNull('tenant_id')->orWhere('tenant_id', $auth->tenant_id)
            ));
    }

    /**
     * Role badalne/delete karne ki ijazat: Super Admin sab kar sakta hai.
     * Tenant Admin sirf apne tenant ke roles badal sakta hai — system roles
     * aur dusre tenant ke roles par 403.
     */
    private function authorizeRoleAccess(Role $role): void
    {
        $auth = auth()->user();

        if ($role->name === 'Super Admin') {
            abort(403);
        }

        if (!$auth->isSuperAdmin() && (int) $role->tenant_id !== (int) $auth->tenant_id) {
            abort(403, 'Ye role aap ke account ka nahi hai.');
        }
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $roles = $this->visibleRolesQuery()
            ->when($search !== '', fn ($q) => $q->where('name', 'LIKE', "%{$search}%"))
            ->withCount('permissions')->latest()->paginate(100)->withQueryString();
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

        // Tenant Admin ka role usi tenant ka hoga; Super Admin ka role system role (tenant_id null)
        $role = Role::create([
            'name' => $request->name,
            'tenant_id' => auth()->user()->tenant_id,
        ]);
        $role->syncPermissions($request->permissions ?? []);

        return redirect()->route('roles.index')->with('success', 'Role ban gaya!');
    }

    public function edit(Role $role)
    {
        $this->authorizeRoleAccess($role);

        $permissions = Permission::whereNotIn('name', ['manage tenants', 'manage site settings'])->get();
        $rolePermissions = $role->permissions->pluck('name')->toArray();
        return view('roles.edit', compact('role', 'permissions', 'rolePermissions'));
    }

    public function update(Request $request, Role $role)
    {
        $this->authorizeRoleAccess($role);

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
        $this->authorizeRoleAccess($role);

        if (in_array($role->name, ['Super Admin', 'Admin', 'Warehouse Manager', 'Driver', 'Shopkeeper'])) {
            return back()->with('error', 'Default role delete nahi kar sakte!');
        }

        $role->delete();
        return redirect()->route('roles.index')->with('success', 'Role delete ho gaya!');
    }
}
