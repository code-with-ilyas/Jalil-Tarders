<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $tenant = auth()->user()->tenant;
        if (!$tenant) {
            return redirect()->route('admin.tenants.index');
        }
        $search = trim((string) $request->get('search', ''));
        $branches = $tenant->branches()
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'LIKE', "%{$search}%")->orWhere('code', 'LIKE', "%{$search}%")->orWhere('phone', 'LIKE', "%{$search}%")->orWhere('address', 'LIKE', "%{$search}%")))
            ->latest()->paginate(100)->withQueryString();

        return view('branches.index', compact('tenant', 'branches'));
    }

    public function create()
    {
        $tenant = auth()->user()->tenant;
        if (!$tenant || !$tenant->canAddBranch()) {
            return redirect()->route('branches.index')
                ->with('error', 'Branch limit reached for your subscription plan.');
        }

        $availableModules = Tenant::AVAILABLE_MODULES;
        return view('branches.create', compact('tenant', 'availableModules'));
    }

    public function store(Request $request)
    {
        $tenant = auth()->user()->tenant;
        if (!$tenant || !$tenant->canAddBranch()) {
            return redirect()->route('branches.index')
                ->with('error', 'Branch limit reached for your subscription plan.');
        }

        $data = $request->validate([
            'name'    => 'required|string|max:120',
            'code'    => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'phone'   => 'nullable|string|max:30',
            'enabled_modules' => 'nullable|array',
        ]);

        Branch::create([
            'tenant_id'       => $tenant->id,
            'name'            => $data['name'],
            'code'            => $data['code'] ?? null,
            'address'         => $data['address'] ?? null,
            'phone'           => $data['phone'] ?? null,
            'enabled_modules' => $data['enabled_modules'] ?? $tenant->enabled_modules,
            'is_primary'      => false,
            'is_active'       => true,
        ]);

        return redirect()->route('branches.index')->with('success', 'Branch added successfully!');
    }

    public function edit(Branch $branch)
    {
        $tenant = auth()->user()->tenant;
        if (!$tenant || (int) $branch->tenant_id !== (int) $tenant->id) {
            abort(403);
        }

        $availableModules = Tenant::AVAILABLE_MODULES;
        return view('branches.edit', compact('tenant', 'branch', 'availableModules'));
    }

    public function update(Request $request, Branch $branch)
    {
        $tenant = auth()->user()->tenant;
        if (!$tenant || (int) $branch->tenant_id !== (int) $tenant->id) {
            abort(403);
        }

        $validModules = array_keys(Tenant::AVAILABLE_MODULES);
        $data = $request->validate([
            'name'              => 'required|string|max:120',
            'code'              => 'nullable|string|max:50',
            'address'           => 'nullable|string|max:255',
            'phone'             => 'nullable|string|max:30',
            'enabled_modules'   => 'nullable|array',
            'enabled_modules.*' => [Rule::in($validModules)],
            'is_active'         => 'nullable|boolean',
        ]);

        $submittedModules = $request->boolean('modules_submitted')
            ? array_values(array_intersect($request->input('enabled_modules', []), $tenant->enabled_modules ?? $validModules))
            : $branch->enabled_modules;

        $branch->update([
            'name'            => $data['name'],
            'code'            => $data['code'] ?? null,
            'address'         => $data['address'] ?? null,
            'phone'           => $data['phone'] ?? null,
            'enabled_modules' => $submittedModules,
            'is_active'       => $branch->is_primary ? true : $request->boolean('is_active'),
        ]);

        return redirect()->route('branches.index')->with('success', 'Branch updated successfully!');
    }

    public function destroy(Branch $branch)
    {
        $tenant = auth()->user()->tenant;
        if (!$tenant || (int) $branch->tenant_id !== (int) $tenant->id) {
            abort(403);
        }

        if ($branch->is_primary) {
            return back()->with('error', 'Primary branch cannot be deleted.');
        }

        if ($branch->users()->exists()) {
            return back()->with('error', 'Reassign or remove staff assigned to this branch before deleting it.');
        }

        $branch->delete();
        return redirect()->route('branches.index')->with('success', 'Branch deleted successfully!');
    }
}
