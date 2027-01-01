<?php

namespace App\Http\Controllers;

use App\Models\Unit;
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

        // Sirf Cotton/Liters/Pieces — extra units yahan bhi nahi dikhengi (delete nahi hoti)
        $query = Unit::whereIn('code', Unit::ALLOWED_CODES)->whereIn('id', Unit::whereIn('code', Unit::ALLOWED_CODES)->selectRaw('MIN(id)')->groupBy('code'));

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

    // Sirf 3 units band hain: Cotton, Liters, Pieces — naya unit add/edit/delete nahi hoga,
    // taake duplicate Cotton dobara na bane.
    public function create()
    {
        return redirect()->route('units.index')->with('error', 'Sirf Cotton, Liters aur Pieces units hain.');
    }

    public function store(Request $request)
    {
        return redirect()->route('units.index')->with('error', 'Sirf Cotton, Liters aur Pieces units hain.');
    }

    public function edit(Unit $unit)
    {
        return redirect()->route('units.index')->with('error', 'Sirf Cotton, Liters aur Pieces units hain.');
    }

    public function update(Request $request, Unit $unit)
    {
        return redirect()->route('units.index')->with('error', 'Sirf Cotton, Liters aur Pieces units hain.');
    }

    public function destroy(Unit $unit)
    {
        return redirect()->route('units.index')->with('error', 'Sirf Cotton, Liters aur Pieces units hain.');
    }
}
