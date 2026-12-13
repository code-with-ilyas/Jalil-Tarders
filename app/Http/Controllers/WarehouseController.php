<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WarehouseController extends Controller
{
    public function index()
    {
        $warehouses = Warehouse::with('location')->latest()->paginate(10);
        return view('warehouses.index', compact('warehouses'));
    }

    public function create()
    {
        return view('warehouses.create');
    }

    public function store(Request $request)
    {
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
        // Warehouse delete karne se pehle check karein ke usme stock hai ya nahi (baad mein add karenge)
        $warehouse->delete(); // Location cascade se delete ho jayegi
        return redirect()->route('warehouses.index')->with('success', 'Warehouse deleted successfully!');
    }
}