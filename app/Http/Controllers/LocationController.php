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
        // Add New par khali create form khulega — purani location ki
        // values bhari hui nahi ayengi.
        $warehouses = Warehouse::where('is_active', true)->get();
        return view('locations.create', compact('warehouses'));
    }

    public function store(Request $request)
    {
        // Save par hamesha NAYA location record banega.
        // Purani Main Warehouse update/overwrite nahi hogi.
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:warehouse,vehicle,shop',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'is_active' => 'boolean',
        ]);

        Location::create([
            'name' => trim($data['name']),
            'type' => $data['type'],
            'warehouse_id' => $data['warehouse_id'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('locations.index')
            ->with('success', 'Location add ho gaya.');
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