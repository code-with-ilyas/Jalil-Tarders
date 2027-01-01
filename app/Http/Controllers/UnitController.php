<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UnitController extends Controller
{
    public function index(Request $request)
    {
        if (!Schema::hasTable('units')) {
            $units = new LengthAwarePaginator([], 0, 15);
            return view('units.index', [
                'units'          => $units,
                'totalUnits'     => 0,
                'retailCount'    => 0,
                'wholesaleCount' => 0,
                'bothCount'      => 0,
                'needsMigration' => true,
                'typeFilter'     => 'all',
                'search'         => '',
            ]);
        }

        Unit::ensureDefaultsExist();

        $search     = trim((string) $request->get('search', ''));
        $typeFilter = $request->get('type', 'all');

        // Sirf Cotton/Liters/Pieces — extra units yahan bhi nahi dikhengi (delete nahi hoti)
        $query = Unit::whereIn('code', Unit::ALLOWED_CODES);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('code', 'LIKE', "%{$search}%");
            });
        }

        if (in_array($typeFilter, ['retail', 'wholesale', 'both'], true)) {
            $query->where('applies_to', $typeFilter);
        }

        $units = $query->orderBy('name')
            ->paginate(100)
            ->appends($request->except('ajax'));

        if ($request->ajax() || $request->wantsJson() || $request->has('ajax')) {
            return response()
                ->view('units.partials.table', compact('units'))
                ->header('Content-Type', 'text/html; charset=utf-8')
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
        }

        $totalUnits     = Unit::whereIn('code', Unit::ALLOWED_CODES)->count();
        $retailCount    = Unit::whereIn('code', Unit::ALLOWED_CODES)->where('applies_to', 'retail')->count();
        $wholesaleCount = Unit::whereIn('code', Unit::ALLOWED_CODES)->where('applies_to', 'wholesale')->count();
        $bothCount      = Unit::whereIn('code', Unit::ALLOWED_CODES)->where('applies_to', 'both')->count();

        return view('units.index', [
            'units'          => $units,
            'totalUnits'     => $totalUnits,
            'retailCount'    => $retailCount,
            'wholesaleCount' => $wholesaleCount,
            'bothCount'      => $bothCount,
            'needsMigration' => false,
            'typeFilter'     => $typeFilter,
            'search'         => $search,
        ]);
    }

    public function create()
    {
        return view('units.create');
    }

    public function store(Request $request)
    {
        if (!Schema::hasTable('units')) {
            return redirect()->route('units.index')
                ->with('error', 'Units table not found. Please run database migrations first (php artisan migrate).');
        }

        $rawCode = $request->filled('code')
            ? Str::slug((string) $request->input('code'), '_')
            : Str::slug((string) $request->input('name'), '_');

        $request->merge(['code' => $rawCode]);

        $tenantId = auth()->user()?->tenant_id;

        $validated = $request->validate([
            'name'       => 'required|string|max:100',
            'code'       => ['required', 'string', 'max:50', Rule::unique('units', 'code')->where('tenant_id', $tenantId)],
            'applies_to' => 'required|in:retail,wholesale,both',
            'is_active'  => 'nullable|boolean',
        ]);

        Unit::create([
            'name'       => $validated['name'],
            'code'       => $validated['code'],
            'applies_to' => $validated['applies_to'],
            'is_active'  => $request->boolean('is_active', true),
        ]);

        return redirect()->route('units.index')->with('success', 'Unit added successfully!');
    }

    public function edit(Unit $unit)
    {
        return view('units.edit', compact('unit'));
    }

    public function update(Request $request, Unit $unit)
    {
        $rawCode = $request->filled('code')
            ? Str::slug((string) $request->input('code'), '_')
            : Str::slug((string) $request->input('name'), '_');

        $request->merge(['code' => $rawCode]);

        $tenantId = auth()->user()?->tenant_id;

        $validated = $request->validate([
            'name'       => 'required|string|max:100',
            'code'       => ['required', 'string', 'max:50', Rule::unique('units', 'code')->where('tenant_id', $tenantId)->ignore($unit->id)],
            'applies_to' => 'required|in:retail,wholesale,both',
            'is_active'  => 'nullable|boolean',
        ]);

        $unit->update([
            'name'       => $validated['name'],
            'code'       => $validated['code'],
            'applies_to' => $validated['applies_to'],
            'is_active'  => $request->has('is_active'),
        ]);

        return redirect()->route('units.index')->with('success', 'Unit updated successfully!');
    }

    public function destroy(Unit $unit)
    {
        $unit->delete();

        return redirect()->route('units.index')->with('success', 'Unit deleted successfully!');
    }
}
