<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Unit;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;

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

        // Saari units dikhengi (default Cotton/Liters/Pieces + user ki banayi hui),
        // lekin ek code ki duplicate rows sirf ek dafa.
        $query = Unit::whereIn('id', Unit::selectRaw('MIN(id)')->groupBy('code'));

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

        $totalUnits     = Unit::count();
        $retailCount    = Unit::where('applies_to', 'retail')->count();
        $wholesaleCount = Unit::where('applies_to', 'wholesale')->count();
        $bothCount      = Unit::where('applies_to', 'both')->count();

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
        $data = $this->validatedUnit($request);
        Unit::create($data);

        return redirect()->route('units.index')->with('success', 'Unit ban gaya hai.');
    }

    public function edit(Unit $unit)
    {
        return view('units.edit', compact('unit'));
    }

    public function update(Request $request, Unit $unit)
    {
        $data = $this->validatedUnit($request, $unit);
        $unit->update($data);

        return redirect()->route('units.index')->with('success', 'Unit update ho gaya hai.');
    }

    public function destroy(Unit $unit)
    {
        $used = Product::where('unit', $unit->code)
            ->orWhere('wholesale_unit', $unit->code)
            ->orWhere('unit', $unit->name)
            ->orWhere('wholesale_unit', $unit->name)
            ->exists();

        if ($used) {
            return redirect()->route('units.index')
                ->with('error', 'Ye unit kisi product mein use ho raha hai, is liye delete nahi ho sakta.');
        }

        $unit->delete();

        return redirect()->route('units.index')->with('success', 'Unit delete ho gaya hai.');
    }

    private function validatedUnit(Request $request, ?Unit $unit = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:50'],
            'applies_to' => ['required', Rule::in(['retail', 'wholesale', 'both'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $code = Str::slug(trim((string) ($data['code'] ?? '')), '_');
        if ($code === '') {
            $code = Str::slug($data['name'], '_');
        }
        // Duplicate code na bane: doosri unit ka code dobara use nahi hoga.
        $duplicate = Unit::where('code', $code)
            ->when($unit, fn ($q) => $q->whereKeyNot($unit->getKey()))
            ->exists();
        if ($duplicate) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'code' => 'Ye unit code pehle se mojood hai.',
            ]);
        }

        return [
            'name' => trim($data['name']),
            'code' => $code,
            'applies_to' => $data['applies_to'],
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
