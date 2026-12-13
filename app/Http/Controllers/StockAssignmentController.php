<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockAssignment;
use App\Models\StockAssignmentItem;
use App\Models\StockMovement;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockAssignmentController extends Controller
{
    public function index()
    {
        $assignments = StockAssignment::with(['fromLocation', 'toLocation', 'vehicle', 'items'])
            ->latest()
            ->paginate(15);

        return view('stock-assignments.index', compact('assignments'));
    }

    public function create()
    {
        $locations = Location::where('is_active', true)->get();
        $vehicles  = Vehicle::where('is_active', true)->with('location')->get();
        $products  = Product::where('is_active', true)->with('stocks')->get();

        $productsData = $products->map(function ($p) {
            return [
                'id'   => $p->id,
                'name' => $p->name,
                'sku'  => $p->sku,
                'unit' => $p->unit,
                'stock_by_location' => $p->stocks->pluck('quantity', 'location_id')->toArray(),
            ];
        });

        return view('stock-assignments.create', compact('locations', 'vehicles', 'productsData'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'from_location_id'   => 'required|exists:locations,id',
            'vehicle_id'         => 'required|exists:vehicles,id',
            'assignment_date'    => 'required|date',
            'items'              => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity'   => 'required|numeric|min:0.01',
            'notes'              => 'nullable|string',
        ]);

        $assignedNo = '';
        $wasUpdated = false;

        DB::transaction(function () use ($request, &$assignedNo, &$wasUpdated) {

            $vehicle = Vehicle::findOrFail($request->vehicle_id);

            if (!$vehicle->location_id) {
                throw ValidationException::withMessages([
                    'vehicle_id' => 'This vehicle has no location assigned. Please set the vehicle\'s location first.',
                ]);
            }

            $toLocationId = $vehicle->location_id;

            if ((int) $toLocationId === (int) $request->from_location_id) {
                throw ValidationException::withMessages([
                    'from_location_id' => 'From Location and Vehicle Location cannot be the same.',
                ]);
            }

            // Reuse existing active assignment for this vehicle + warehouse instead of creating duplicate rows
            $assignment = StockAssignment::where('vehicle_id', $vehicle->id)
                ->where('from_location_id', $request->from_location_id)
                ->whereIn('status', ['completed', 'partial_returned'])
                ->latest('id')
                ->first();

            if ($assignment) {
                $wasUpdated = true;
                $mergedNotes = trim((string) ($assignment->notes ?? ''));
                if ($request->filled('notes')) {
                    $mergedNotes = trim($mergedNotes . ($mergedNotes !== '' ? "\n" : '') . $request->notes);
                }
                $assignment->update([
                    'assignment_date' => $request->assignment_date,
                    'status'          => 'completed',
                    'notes'           => $mergedNotes !== '' ? $mergedNotes : null,
                ]);
            } else {
                $assignment = StockAssignment::create([
                    'assignment_no'    => 'SA-' . strtoupper(uniqid()),
                    'from_location_id' => $request->from_location_id,
                    'to_location_id'   => $toLocationId,
                    'vehicle_id'       => $vehicle->id,
                    'assignment_date'  => $request->assignment_date,
                    'notes'            => $request->notes,
                    'status'           => 'completed',
                    'created_by'       => auth()->id(),
                ]);
            }

            $assignedNo = $assignment->assignment_no;

            foreach ($request->items as $item) {
                $qty = (float) $item['quantity'];

                // Refuse to transfer more than the warehouse actually holds
                $available = (float) (Stock::where('location_id', $request->from_location_id)
                    ->where('product_id', $item['product_id'])
                    ->value('quantity') ?? 0);

                if ($qty > $available) {
                    throw ValidationException::withMessages([
                        'items' => "Not enough stock at source for product #{$item['product_id']}. Available: {$available}.",
                    ]);
                }

                $liveOnVehicle = max(0, (float) (Stock::where('location_id', $toLocationId)
                    ->where('product_id', $item['product_id'])
                    ->value('quantity') ?? 0));

                $existingItem = StockAssignmentItem::where('stock_assignment_id', $assignment->id)
                    ->where('product_id', $item['product_id'])
                    ->first();

                if ($existingItem) {
                    // Only count stock currently remaining on the vehicle + returned_quantity + new qty (ignore already-sold prior qty)
                    $existingItem->update([
                        'quantity' => (float) ($existingItem->returned_quantity ?? 0) + $liveOnVehicle + $qty,
                    ]);
                } else {
                    StockAssignmentItem::create([
                        'stock_assignment_id' => $assignment->id,
                        'product_id'          => $item['product_id'],
                        'quantity'            => $qty,
                        'returned_quantity'   => 0,
                    ]);
                }

                $moved = Stock::move(
                    $request->from_location_id,
                    $toLocationId,
                    $item['product_id'],
                    $qty
                );

                StockMovement::create([
                    'from_location_id' => $request->from_location_id,
                    'to_location_id'   => $toLocationId,
                    'product_id'       => $item['product_id'],
                    'quantity'         => $moved,
                    'type'             => 'transfer',
                    'reference_type'   => StockAssignment::class,
                    'reference_id'     => $assignment->id,
                    'created_by'       => auth()->id(),
                ]);
            }
        });

        $msg = $wasUpdated
            ? "Stock updated in existing vehicle assignment ({$assignedNo})!"
            : 'Stock assigned successfully!';

        return redirect()->route('stock-assignments.index')
            ->with('success', $msg);
    }

    public function show(StockAssignment $stockAssignment)
    {
        $stockAssignment->load([
            'fromLocation', 'toLocation', 'vehicle', 'items.product', 'createdBy',
        ]);

        $vehicleStockMap = Stock::where('location_id', $stockAssignment->to_location_id)
            ->pluck('quantity', 'product_id')
            ->toArray();

        return view('stock-assignments.show', compact('stockAssignment', 'vehicleStockMap'));
    }

    // ==========================================
    // Delete & reverse assignment — FIXED
    // ==========================================
    public function destroy(StockAssignment $stockAssignment)
    {
        DB::transaction(function () use ($stockAssignment) {

            // Reload fresh item rows
            $stockAssignment->load('items');

            foreach ($stockAssignment->items as $item) {
                $remaining = (float) ($item->quantity - ($item->returned_quantity ?? 0));

                if ($remaining <= 0) {
                    continue;
                }

                // SAFE move: cap at what the vehicle actually holds.
                // If the vehicle already returned/sold this stock,
                // nothing moves back (no negative), and the caller
                // gets accurate movement quantities.
                $moved = Stock::move(
                    $stockAssignment->to_location_id,
                    $stockAssignment->from_location_id,
                    $item->product_id,
                    $remaining
                );

                if ($moved > 0) {
                    StockMovement::create([
                        'from_location_id' => $stockAssignment->to_location_id,
                        'to_location_id'   => $stockAssignment->from_location_id,
                        'product_id'       => $item->product_id,
                        'quantity'         => $moved,
                        'type'             => 'reversal',
                        'reference_type'   => StockAssignment::class,
                        'reference_id'     => $stockAssignment->id,
                        'created_by'       => auth()->id(),
                    ]);
                }
            }

            // Keep the original movements for audit history; do NOT wipe them.
            // (Wiping was fine when we also wiped the stock math, but now the
            //  movements are the source of truth for reconciliation.)

            $stockAssignment->items()->delete();
            $stockAssignment->delete();
        });

        return back()->with('success', 'Stock assignment reversed and deleted.');
    }

    public function returnForm(StockAssignment $stockAssignment)
    {
        if ($stockAssignment->status === 'returned') {
            return redirect()->route('stock-assignments.index')
                ->with('error', 'This assignment has already been fully returned.');
        }

        $stockAssignment->load('items.product', 'fromLocation', 'toLocation', 'vehicle');

        $vehicleStockMap = Stock::where('location_id', $stockAssignment->to_location_id)
            ->pluck('quantity', 'product_id')
            ->toArray();

        return view('stock-assignments.return', compact('stockAssignment', 'vehicleStockMap'));
    }

    public function processReturn(Request $request, StockAssignment $stockAssignment)
    {
        if ($stockAssignment->status === 'returned') {
            return redirect()->route('stock-assignments.index')
                ->with('error', 'This assignment has already been fully returned.');
        }

        $request->validate([
            'quantities'   => 'required|array',
            'quantities.*' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $stockAssignment) {
            $totalReturned      = 0;
            $totalLeftOnVehicle = 0;

            foreach ($stockAssignment->items as $item) {
                $returnQty = (float) ($request->quantities[$item->id] ?? 0);
                $onVehicle = max(0, (float) (Stock::where('location_id', $stockAssignment->to_location_id)
                    ->where('product_id', $item->product_id)
                    ->value('quantity') ?? 0));
                $maxReturnable = min($onVehicle, max(0, (float) $item->remainingQuantity()));

                if ($returnQty <= 0 || $maxReturnable <= 0) {
                    $totalLeftOnVehicle += $maxReturnable;
                    continue;
                }

                if ($returnQty > $maxReturnable) {
                    $returnQty = $maxReturnable;
                }

                // SAFE move: capped at what vehicle actually holds
                $moved = Stock::move(
                    $stockAssignment->to_location_id,
                    $stockAssignment->from_location_id,
                    $item->product_id,
                    $returnQty
                );

                if ($moved <= 0) {
                    $totalLeftOnVehicle += $maxReturnable;
                    continue; // nothing physically there to return
                }

                $item->returned_quantity = ($item->returned_quantity ?? 0) + $moved;
                $item->save();

                $totalReturned += $moved;
                $afterVehicle = max(0, (float) (Stock::where('location_id', $stockAssignment->to_location_id)
                    ->where('product_id', $item->product_id)
                    ->value('quantity') ?? 0));
                $totalLeftOnVehicle += min($afterVehicle, max(0, (float) $item->remainingQuantity()));

                StockMovement::create([
                    'from_location_id' => $stockAssignment->to_location_id,
                    'to_location_id'   => $stockAssignment->from_location_id,
                    'product_id'       => $item->product_id,
                    'quantity'         => $moved,
                    'type'             => 'return',
                    'reference_type'   => StockAssignment::class,
                    'reference_id'     => $stockAssignment->id,
                    'created_by'       => auth()->id(),
                ]);
            }

            if ($totalLeftOnVehicle <= 0) {
                $stockAssignment->update(['status' => 'returned']);
            } elseif ($totalReturned > 0) {
                $stockAssignment->update(['status' => 'partial_returned']);
            }
        });

        return redirect()->route('stock-assignments.show', $stockAssignment)
            ->with('success', 'Stock return processed successfully!');
    }

    public function fullReturn(StockAssignment $stockAssignment)
    {
        if ($stockAssignment->status === 'returned') {
            return redirect()->route('stock-assignments.index')
                ->with('error', 'This assignment has already been fully returned.');
        }

        DB::transaction(function () use ($stockAssignment) {
            foreach ($stockAssignment->items as $item) {
                $remaining = (float) $item->remainingQuantity();
                if ($remaining <= 0) continue;

                // SAFE move: cap at what vehicle actually holds
                $moved = Stock::move(
                    $stockAssignment->to_location_id,
                    $stockAssignment->from_location_id,
                    $item->product_id,
                    $remaining
                );

                if ($moved <= 0) {
                    continue; // nothing physically there to return
                }

                // Mark returned by what actually moved
                $item->returned_quantity = ($item->returned_quantity ?? 0) + $moved;
                $item->save();

                StockMovement::create([
                    'from_location_id' => $stockAssignment->to_location_id,
                    'to_location_id'   => $stockAssignment->from_location_id,
                    'product_id'       => $item->product_id,
                    'quantity'         => $moved,
                    'type'             => 'return',
                    'reference_type'   => StockAssignment::class,
                    'reference_id'     => $stockAssignment->id,
                    'created_by'       => auth()->id(),
                ]);
            }

            $stockAssignment->update(['status' => 'returned']);
        });

        return redirect()->route('stock-assignments.show', $stockAssignment)
            ->with('success', 'All stock returned to warehouse successfully!');
    }
}