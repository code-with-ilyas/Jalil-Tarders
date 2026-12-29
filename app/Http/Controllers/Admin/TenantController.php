<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TenantController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $statusFilter = $request->get('status', 'all');

        $query = Tenant::withCount(['branches', 'users'])
            ->with('primaryBranch');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('owner_name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%")
                  ->orWhere('slug', 'LIKE', "%{$search}%");
            });
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'suspended') {
            $query->where('is_active', false);
        } elseif ($statusFilter === 'single') {
            $query->where('mode', 'single');
        } elseif ($statusFilter === 'multiple') {
            $query->where('mode', 'multiple');
        }

        $tenants = $query->latest()->paginate(100)->withQueryString();
        $availableModules = Tenant::AVAILABLE_MODULES;

        $allTenants = Tenant::select(['id', 'is_active', 'mode', 'subscription_type', 'subscription_expires_at'])->get();
        $stats = [
            'total'     => $allTenants->count(),
            'active'    => $allTenants->where('is_active', true)->count(),
            'suspended' => $allTenants->where('is_active', false)->count(),
            'single'    => $allTenants->where('mode', 'single')->count(),
            'multiple'  => $allTenants->where('mode', 'multiple')->count(),
            'lifetime'  => $allTenants->where('subscription_type', 'lifetime')->count(),
        ];

        return view('admin.tenants.index', compact(
            'tenants',
            'availableModules',
            'search',
            'statusFilter',
            'stats'
        ));
    }

    public function store(Request $request)
    {
        $validModuleKeys = array_keys(Tenant::AVAILABLE_MODULES);

        $validated = $request->validate([
            'company_name'        => ['required', 'string', 'max:255'],
            'owner_name'          => ['required', 'string', 'max:255'],
            'email'               => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone'               => ['nullable', 'string', 'max:30'],
            'password'            => ['required', 'string', 'min:8'],
            'profile_photo'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'mode'                => ['required', Rule::in(['single', 'multiple'])],
            'branch_limit'        => ['nullable', 'integer', 'min:1'],
            'branch_name'         => ['nullable', 'string', 'max:120'],
            'enabled_modules'     => ['nullable', 'array'],
            'enabled_modules.*'   => [Rule::in($validModuleKeys)],
            'subscription_type'   => ['required', Rule::in(['lifetime', 'expiring'])],
            'subscription_amount' => ['nullable', 'numeric', 'min:0'],
            'expires_at'          => ['nullable', 'date'],
            'duration_months'     => ['nullable', 'integer', 'min:1', 'max:120'],
        ]);

        DB::transaction(function () use ($request, $validated) {
            $baseSlug = Str::slug($validated['company_name']) ?: 'client';
            $slug = $baseSlug;
            $counter = 1;
            while (Tenant::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . (++$counter);
            }

            $mode = $validated['mode'];
            $branchLimit = $mode === 'single'
                ? 1
                : ($request->filled('branch_limit') ? (int) $validated['branch_limit'] : null);

            $modules = !empty($validated['enabled_modules'])
                ? array_values($validated['enabled_modules'])
                : Tenant::defaultModules();

            $subType = $validated['subscription_type'];
            $expiresAt = null;
            if ($subType === 'expiring') {
                if (!empty($validated['expires_at'])) {
                    $expiresAt = Carbon::parse($validated['expires_at'])->endOfDay();
                } else {
                    $months = (int) ($validated['duration_months'] ?? 1);
                    $expiresAt = now()->addMonths($months)->endOfDay();
                }
            }

            $tenant = Tenant::create([
                'name'                    => $validated['company_name'],
                'slug'                    => $slug,
                'owner_name'              => $validated['owner_name'],
                'email'                   => $validated['email'],
                'phone'                   => $validated['phone'] ?? null,
                'mode'                    => $mode,
                'branch_limit'            => $branchLimit,
                'is_active'               => true,
                'subscription_type'       => $subType,
                'subscription_amount'     => (float) ($validated['subscription_amount'] ?? 0),
                'subscription_starts_at'  => now(),
                'subscription_expires_at' => $expiresAt,
                'grace_days'              => 7,
                'enabled_modules'         => $modules,
            ]);

            $branch = Branch::create([
                'tenant_id'       => $tenant->id,
                'name'            => trim((string) ($validated['branch_name'] ?? '')) ?: 'Main Branch',
                'code'            => 'BR-01',
                'phone'           => $validated['phone'] ?? null,
                'enabled_modules' => $modules,
                'is_primary'      => true,
                'is_active'       => true,
            ]);

            $photoPath = null;
            if ($request->hasFile('profile_photo')) {
                $dir = public_path('uploads/profiles');
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $file = $request->file('profile_photo');
                $filename = 'tenant-' . $tenant->id . '-' . time() . '.' . $file->getClientOriginalExtension();
                $file->move($dir, $filename);
                $photoPath = 'uploads/profiles/' . $filename;
            }

            $owner = User::create([
                'tenant_id'     => $tenant->id,
                'branch_id'     => $branch->id,
                'name'          => $validated['owner_name'],
                'email'         => $validated['email'],
                'phone'         => $validated['phone'] ?? null,
                'profile_photo' => $photoPath,
                'password'      => Hash::make($validated['password']),
                'is_driver'     => false,
                'is_active'     => true,
            ]);

            $owner->assignRole('Admin');
        });

        return redirect()->route('admin.tenants.index')
            ->with('success', 'New client account, initial branch, and owner login created successfully!');
    }

    public function updateLimit(Request $request, Tenant $tenant)
    {
        $validated = $request->validate([
            'mode'         => ['required', Rule::in(['single', 'multiple'])],
            'branch_limit' => ['nullable', 'integer', 'min:1'],
        ]);

        $mode = $validated['mode'];
        $limit = $mode === 'single'
            ? 1
            : ($request->filled('branch_limit') ? (int) $validated['branch_limit'] : null);

        $tenant->update([
            'mode'         => $mode,
            'branch_limit' => $limit,
        ]);

        return back()->with('success', "Access mode & branch limit updated for {$tenant->name}.");
    }

    public function renew(Request $request, Tenant $tenant)
    {
        $validated = $request->validate([
            'subscription_type'   => ['required', Rule::in(['lifetime', 'expiring'])],
            'extend_months'       => ['nullable', 'integer', 'min:1', 'max:120'],
            'expires_at'          => ['nullable', 'date'],
            'subscription_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $updates = [
            'subscription_type' => $validated['subscription_type'],
        ];

        if ($request->filled('subscription_amount')) {
            $updates['subscription_amount'] = (float) $validated['subscription_amount'];
        }

        if ($validated['subscription_type'] === 'lifetime') {
            $updates['subscription_expires_at'] = null;
        } else {
            if (!empty($validated['expires_at'])) {
                $updates['subscription_expires_at'] = Carbon::parse($validated['expires_at'])->endOfDay();
            } else {
                $months = (int) ($validated['extend_months'] ?? 1);
                $base = ($tenant->subscription_expires_at && $tenant->subscription_expires_at->isFuture())
                    ? $tenant->subscription_expires_at->copy()
                    : now();
                $updates['subscription_expires_at'] = $base->addMonths($months)->endOfDay();
            }
            if (!$tenant->subscription_starts_at) {
                $updates['subscription_starts_at'] = now();
            }
        }

        $tenant->update($updates);

        return back()->with('success', "Subscription updated for {$tenant->name}.");
    }

    public function toggle(Tenant $tenant)
    {
        $tenant->update(['is_active' => !$tenant->is_active]);

        return back()->with(
            'success',
            $tenant->name . ' has been ' . ($tenant->is_active ? 'activated' : 'suspended') . '.'
        );
    }

    public function updateModules(Request $request, Tenant $tenant)
    {
        $validModuleKeys = array_keys(Tenant::AVAILABLE_MODULES);

        $validated = $request->validate([
            'enabled_modules'   => ['nullable', 'array'],
            'enabled_modules.*' => [Rule::in($validModuleKeys)],
        ]);

        $modules = array_values($validated['enabled_modules'] ?? []);

        $tenant->update(['enabled_modules' => $modules]);
        $tenant->branches()->update(['enabled_modules' => $modules]);

        return back()->with('success', "Enabled modules updated for {$tenant->name}.");
    }
}
