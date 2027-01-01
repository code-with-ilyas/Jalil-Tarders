<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Warehouse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $locations = Location::with('warehouse')
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'LIKE', "%{$search}%")->orWhere('type', 'LIKE', "%{$search}%")))
            ->latest()->paginate(100)->withQueryString();
        return view('locations.index', compact('locations'));
    }

    public function create()
    {
        // Create page hamesha khulega — sirf Main Warehouse add hoga
        $mainLocation = Location::mainWarehouse();
        $warehouses = Warehouse::where('is_active', true)->get();
        return view('locations.create', compact('mainLocation', 'warehouses'));
    }

    public function store(Request $request)
    {
        // Sirf Main Warehouse add hoga — doosri location nahi banegi.
        // Main pehle se hai to wohi active/update ho jayega, duplicate nahi.
        $data = $request->validate(['name' => 'nullable|string|max:255']);
        $name = trim((string) ($data['name'] ?? '')) ?: 'Main Warehouse';
        $main = Location::mainWarehouse() ?? Location::where('type', 'warehouse')->orderBy('id')->first();
        if ($main) {
            $main->update(['name' => $name, 'type' => 'warehouse', 'is_active' => true]);
        } else {
            Location::create(['name' => $name, 'type' => 'warehouse', 'is_active' => true]);
        }
        return redirect()->route('locations.index')
            ->with('success', 'Main Warehouse add ho gaya — ab stock add hoga.');
    }

    public function edit(Location $location)
    {
        $warehouses = Warehouse::where('is_active', true)->get();
        return view('locations.edit', compact('location', 'warehouses'));
    }

    public function update(Request $request, Location $location)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:warehouse,vehicle,shop',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'is_active' => 'boolean',
        ]);

        $location->update([
            'name' => $request->name,
            'type' => $request->type,
            'warehouse_id' => $request->warehouse_id,
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->route('locations.index')->with('success', 'Location updated successfully!');
    }

    public function destroy(Location $location)
    {
        $location->delete();
        return redirect()->route('locations.index')->with('success', 'Location deleted successfully!');
    }
}