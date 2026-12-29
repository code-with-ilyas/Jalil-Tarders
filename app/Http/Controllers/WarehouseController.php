<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WarehouseController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $warehouses = Warehouse::with('location')
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'LIKE', "%{$search}%")->orWhere('address', 'LIKE', "%{$search}%")->orWhere('phone', 'LIKE', "%{$search}%")))
            ->latest()->paginate(100)->withQueryString();
        $warehouseExists = Warehouse::exists();
        return view('warehouses.index', compact('warehouses', 'warehouseExists'));
    }

    public function create()
    {
        // Sirf Main Warehouse — ek warehouse ho to doosra add band hai
        if (Warehouse::exists()) {
            return redirect()->route('warehouses.index')
                ->with('error', 'Sirf Main Warehouse hai — doosra warehouse add nahi ho sakta.');
        }
        return view('warehouses.create');
    }

    public function store(Request $request)
    {
        // Sirf Main Warehouse — ek warehouse ho to doosra add band hai
        if (Warehouse::exists()) {
            return redirect()->route('warehouses.index')
                ->with('error', 'Sirf Main Warehouse hai — doosra warehouse add nahi ho sakta.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
        ]);

        DB::transaction(function () use ($request) {
            // Warehouse create karein
            $warehouse = Warehouse::create([
                'name' => $request->name,
                'address' => $request->address,
                'phone' => $request->phone,
                'is_active' => true,
            ]);

            // Us warehouse ke liye ek Location bhi create karein (stock track karne ke liye)
            Location::create([
                'name' => $warehouse->name, // Location ka naam warehouse ke naam jaisa
                'type' => 'warehouse',
                'warehouse_id' => $warehouse->id,
                'is_active' => true,
            ]);
        });

        return redirect()->route('warehouses.index')->with('success', 'Warehouse created successfully!');
    }

    public function show(Warehouse $warehouse)
    {
        $warehouse->load(['location.stocks.product']);

        return view('warehouses.show', compact('warehouse'));
    }

    public function edit(Warehouse $warehouse)
    {
        return view('warehouses.edit', compact('warehouse'));
    }

    public function update(Request $request, Warehouse $warehouse)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'is_active' => 'boolean',
        ]);

        DB::transaction(function () use ($request, $warehouse) {
            $warehouse->update([
                'name' => $request->name,
                'address' => $request->address,
                'phone' => $request->phone,
                'is_active' => $request->has('is_active'),
            ]);

            // Location ka naam bhi update karein agar warehouse ka naam badla ho
            if ($warehouse->location) {
                $warehouse->location->update(['name' => $request->name]);
            }
        });

        return redirect()->route('warehouses.index')->with('success', 'Warehouse updated successfully!');
    }

    public function destroy(Warehouse $warehouse)
    {
        // Warehouse delete karne se pehle stock check karein — stock maujood ho
        // ya driver ke paas is warehouse ka stock gaya ho to delete nahi hoga
        $location = $warehouse->location;

        if ($location) {
            $hasStock = $location->stocks()
                ->where(fn ($q) => $q->where('quantity', '>', 0)->orWhere('reserved_quantity', '>', 0))
                ->exists();

            $hasOpenAssignments = \App\Models\StockAssignment::where('from_location_id', $location->id)
                ->whereIn('status', ['pending', 'partial_returned'])
                ->exists();

            if ($hasStock || $hasOpenAssignments) {
                return back()->with('error', 'Is warehouse mein abhi stock maujood hai ya driver ke paas stock gaya hua hai — pehle stock khatam/transfer karein, phir delete karein!');
            }
        }

        $warehouse->delete(); // Location cascade se delete ho jayegi
        return redirect()->route('warehouses.index')->with('success', 'Warehouse deleted successfully!');
    }
}