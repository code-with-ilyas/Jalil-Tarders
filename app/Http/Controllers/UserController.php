<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $auth       = auth()->user();
        $search     = $request->filled('search') ? trim((string) $request->search) : '';
        $roleFilter = $request->filled('role') ? trim((string) $request->role) : '';

        $roles = $this->visibleRoles($auth)->orderBy('name')->pluck('name');

        $users = User::with(['roles', 'permissions', 'branch', 'vehicle'])
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'Super Admin'))
            ->when(!$auth->isSuperAdmin(), fn ($q) => $q->where('tenant_id', $auth->tenant_id))
            ->when($roleFilter !== '', fn ($q) => $q->whereHas('roles', fn ($rq) => $rq->where('name', $roleFilter)))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('email', 'LIKE', "%{$search}%")
                        ->orWhere('phone', 'LIKE', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(100)
            ->withQueryString();

        if ($request->ajax() || $request->has('ajax')) {
            return response()
                ->view('users.partials.table', compact('users'))
                ->header('Content-Type', 'text/html; charset=utf-8');
        }

        return view('users.index', compact('users', 'roles', 'roleFilter'));
    }

    public function create()
    {
        $auth = auth()->user();

        return view('users.create', $this->formOptions($auth));
    }

    public function store(Request $request)
    {
        $auth = auth()->user();

        $request->validate([
            'name'                => 'required|string|max:255',
            'email'               => 'required|email|unique:users,email',
            'phone'               => 'nullable|string|max:30',
            'password'            => 'required|string|min:8|confirmed',
            'role'                => ['required', $this->visibleRoleRule($auth), Rule::notIn(['Super Admin'])],
            'branch_id'           => [
                'nullable',
                Rule::exists('branches', 'id')->where(fn ($q) => $q->where('tenant_id', $auth->tenant_id)),
            ],
            'vehicle_id'          => [
                'nullable',
                Rule::exists('vehicles', 'id')->when(
                    !$auth->isSuperAdmin() && $auth->tenant_id !== null,
                    fn ($rule) => $rule->where('tenant_id', $auth->tenant_id)
                ),
            ],
            'extra_permissions'   => 'nullable|array',
            'extra_permissions.*' => [
                'exists:permissions,name',
                Rule::notIn(['manage tenants', 'manage site settings']),
            ],
        ]);

        $branchId = ($auth->tenant && $auth->tenant->isMultiBranch() && $request->filled('branch_id'))
            ? (int) $request->branch_id
            : $auth->branch_id;

        DB::transaction(function () use ($request, $auth, $branchId) {
            $user = User::create([
                'tenant_id' => $auth->tenant_id,
                'branch_id' => $branchId,
                'name'      => $request->name,
                'email'     => $request->email,
                'phone'     => $request->phone,
                'password'  => Hash::make($request->password),
                'is_driver' => $request->role === 'Driver',
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            ]);

            $user->assignRole($request->role);
            $user->syncPermissions($request->input('extra_permissions', []));

            $this->syncDriverVehicle($user, $request->role, $request->filled('vehicle_id') ? (int) $request->vehicle_id : null);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('users.index')->with('success', 'Naya account successfully assign ho gaya!');
    }

    public function show(User $user)
    {
        $auth = auth()->user();
        if ($user->isSuperAdmin() || (!$auth->isSuperAdmin() && (int) $user->tenant_id !== (int) $auth->tenant_id)) {
            abort(403);
        }

        $user->load(['roles', 'permissions', 'branch', 'vehicle']);

        return view('users.show', compact('user'));
    }

    public function edit(User $user)
    {
        $auth = auth()->user();
        if ($user->isSuperAdmin() || (!$auth->isSuperAdmin() && (int) $user->tenant_id !== (int) $auth->tenant_id)) {
            abort(403);
        }

        $user->load(['roles', 'permissions', 'vehicle']);

        return view('users.edit', array_merge(
            ['user' => $user, 'directPermissions' => $user->getDirectPermissions()->pluck('name')->toArray()],
            $this->formOptions($auth)
        ));
    }

    public function update(Request $request, User $user)
    {
        $auth = auth()->user();
        if ($user->isSuperAdmin() || (!$auth->isSuperAdmin() && (int) $user->tenant_id !== (int) $auth->tenant_id)) {
            abort(403);
        }

        $request->validate([
            'name'                => 'required|string|max:255',
            'email'               => 'required|email|unique:users,email,' . $user->id,
            'phone'               => 'nullable|string|max:30',
            'password'            => 'nullable|string|min:8|confirmed',
            'role'                => ['required', $this->visibleRoleRule($auth), Rule::notIn(['Super Admin'])],
            'branch_id'           => [
                'nullable',
                Rule::exists('branches', 'id')->where(fn ($q) => $q->where('tenant_id', $auth->tenant_id)),
            ],
            'vehicle_id'          => [
                'nullable',
                Rule::exists('vehicles', 'id')->when(
                    !$auth->isSuperAdmin() && $auth->tenant_id !== null,
                    fn ($rule) => $rule->where('tenant_id', $auth->tenant_id)
                ),
            ],
            'extra_permissions'   => 'nullable|array',
            'extra_permissions.*' => [
                'exists:permissions,name',
                Rule::notIn(['manage tenants', 'manage site settings']),
            ],
        ]);

        DB::transaction(function () use ($request, $auth, $user) {
            $user->name      = $request->name;
            $user->email     = $request->email;
            $user->phone     = $request->phone;
            $user->is_driver = $request->role === 'Driver';
            $user->is_active = $request->boolean('is_active');

            if ($auth->tenant && $auth->tenant->isMultiBranch() && $request->filled('branch_id')) {
                $user->branch_id = (int) $request->branch_id;
            }

            if ($request->filled('password')) {
                $user->password = Hash::make($request->password);
            }

            $user->save();
            $user->syncRoles([$request->role]);
            $user->syncPermissions($request->input('extra_permissions', []));

            $this->syncDriverVehicle($user, $request->role, $request->filled('vehicle_id') ? (int) $request->vehicle_id : null);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('users.index')->with('success', 'Account update ho gaya!');
    }

    public function destroy(User $user)
    {
        $auth = auth()->user();
        if ($user->isSuperAdmin() || (!$auth->isSuperAdmin() && (int) $user->tenant_id !== (int) $auth->tenant_id)) {
            abort(403);
        }

        if ($user->id === auth()->user()->id) {
            return back()->with('error', 'Aap khud ko delete nahi kar sakte!');
        }

        Vehicle::where('driver_id', $user->id)->update(['driver_id' => null]);
        $user->delete();

        return redirect()->route('users.index')->with('success', 'User delete ho gaya!');
    }

    /**
     * Tenant Admin ko sirf system roles aur apne tenant ke roles milte hain.
     */
    private function visibleRoles(User $auth)
    {
        return Role::where('name', '!=', 'Super Admin')
            ->when(!$auth->isSuperAdmin(), fn ($q) => $q->where(
                fn ($sub) => $sub->whereNull('tenant_id')->orWhere('tenant_id', $auth->tenant_id)
            ));
    }

    private function visibleRoleRule(User $auth)
    {
        return Rule::exists('roles', 'name')->when(
            !$auth->isSuperAdmin(),
            fn ($rule) => $rule->where(fn ($q) => $q->whereNull('tenant_id')->orWhere('tenant_id', $auth->tenant_id))
        );
    }

    private function formOptions(User $auth): array
    {
        $roles = $this->visibleRoles($auth)
            ->with('permissions')
            ->orderBy('name')
            ->get();

        $rolePermissionsMap = $roles->mapWithKeys(fn (Role $r) => [
            $r->name => $r->permissions->pluck('name')->values()->all(),
        ])->all();

        $permissions = Permission::whereNotIn('name', ['manage tenants', 'manage site settings'])
            ->orderBy('name')
            ->get();

        $branches = ($auth->tenant && $auth->tenant->isMultiBranch())
            ? $auth->tenant->branches()->where('is_active', true)->orderByDesc('is_primary')->orderBy('name')->get()
            : collect();

        $vehicles = Vehicle::where('is_active', true)
            ->when(!$auth->isSuperAdmin() && $auth->tenant_id !== null, fn ($q) => $q->where('tenant_id', $auth->tenant_id))
            ->with('driver')
            ->orderBy('name')
            ->get();

        return compact('roles', 'rolePermissionsMap', 'permissions', 'branches', 'vehicles');
    }

    private function syncDriverVehicle(User $user, string $roleName, ?int $vehicleId): void
    {
        if ($roleName !== 'Driver') {
            Vehicle::where('driver_id', $user->id)->update(['driver_id' => null]);
            return;
        }

        Vehicle::where('driver_id', $user->id)
            ->when($vehicleId !== null, fn ($q) => $q->where('id', '!=', $vehicleId))
            ->update(['driver_id' => null]);

        if ($vehicleId !== null) {
            $vehicle = Vehicle::find($vehicleId);
            if ($vehicle) {
                $vehicle->update([
                    'driver_id'    => $user->id,
                    'driver_name'  => $user->name,
                    'driver_phone' => $user->phone ?: $vehicle->driver_phone,
                ]);
            }
        }
    }
}
