<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VehicleController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $vehicles = Vehicle::with(['location', 'driver'])
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'LIKE', "%{$search}%")->orWhere('plate_number', 'LIKE', "%{$search}%")->orWhere('driver_name', 'LIKE', "%{$search}%")->orWhere('driver_phone', 'LIKE', "%{$search}%")))
            ->latest()->paginate(100)->withQueryString();
        return view('vehicles.index', compact('vehicles'));
    }

    public function create()
    {
        $auth = auth()->user();
        $drivers = User::role('Driver')
            ->where('is_active', true)
            ->when(!$auth->isSuperAdmin(), fn ($q) => $q->where('tenant_id', $auth->tenant_id))
            ->get();
        return view('vehicles.create', compact('drivers'));
    }

    public function store(Request $request)
    {
        $tenantId = auth()->user()?->tenant_id;

        $request->validate([
            'name' => 'required|string|max:255',
            'plate_number' => [
                'required',
                'string',
                'max:50',
                \Illuminate\Validation\Rule::unique('vehicles', 'plate_number')->where('tenant_id', $tenantId),
            ],
            'driver_id' => 'nullable|exists:users,id',
            'driver_name' => 'nullable|string|max:255',
            'driver_phone' => 'nullable|string|max:20',
        ]);

        DB::transaction(function () use ($request) {
            $location = Location::create([
                'name' => $request->name . ' (' . $request->plate_number . ')',
                'type' => 'vehicle',
                'is_active' => true,
            ]);

            Vehicle::create([
                'name' => $request->name,
                'plate_number' => $request->plate_number,
                'driver_id' => $request->driver_id,
                'driver_name' => $request->driver_name,
                'driver_phone' => $request->driver_phone,
                'location_id' => $location->id,
                'is_active' => true,
            ]);
        });

        return redirect()->route('vehicles.index')->with('success', 'Vehicle created successfully!');
    }

    public function show(Vehicle $vehicle)
    {
        $vehicle->load(['location', 'driver']);

        $assignments = \App\Models\StockAssignment::where('vehicle_id', $vehicle->id)
            ->with(['fromLocation', 'toLocation'])
            ->latest()
            ->paginate(100);

        return view('vehicles.show', compact('vehicle', 'assignments'));
    }

    public function edit(Vehicle $vehicle)
    {
        $auth = auth()->user();
        $drivers = User::role('Driver')
            ->where('is_active', true)
            ->when(!$auth->isSuperAdmin(), fn ($q) => $q->where('tenant_id', $auth->tenant_id))
            ->get();
        return view('vehicles.edit', compact('vehicle', 'drivers'));
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $tenantId = auth()->user()?->tenant_id;

        $request->validate([
            'name' => 'required|string|max:255',
            'plate_number' => [
                'required',
                'string',
                'max:50',
                \Illuminate\Validation\Rule::unique('vehicles', 'plate_number')
                    ->where('tenant_id', $tenantId)
                    ->ignore($vehicle->id),
            ],
            'driver_id' => 'nullable|exists:users,id',
            'driver_name' => 'nullable|string|max:255',
            'driver_phone' => 'nullable|string|max:20',
            'is_active' => 'boolean',
        ]);

        DB::transaction(function () use ($request, $vehicle) {
            $vehicle->update([
                'name' => $request->name,
                'plate_number' => $request->plate_number,
                'driver_id' => $request->driver_id,
                'driver_name' => $request->driver_name,
                'driver_phone' => $request->driver_phone,
                'is_active' => $request->has('is_active'),
            ]);

            if ($vehicle->location) {
                $vehicle->location->update([
                    'name' => $request->name . ' (' . $request->plate_number . ')'
                ]);
            }
        });

        return redirect()->route('vehicles.index')->with('success', 'Vehicle updated successfully!');
    }

    public function destroy(Vehicle $vehicle)
    {
        $vehicle->delete();
        return redirect()->route('vehicles.index')->with('success', 'Vehicle deleted successfully!');
    }
}