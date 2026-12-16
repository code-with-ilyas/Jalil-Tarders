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

    public function edit(StockAssignment $stockAssignment)
    {
        if ($stockAssignment->status === 'returned') {
            return redirect()->route('stock-assignments.index')
                ->with('error', 'Ye assignment mukammal wapas ho chuki hai, isay edit nahi kiya ja sakta.');
        }

        $stockAssignment->load(['fromLocation', 'toLocation', 'vehicle', 'items.product']);
        $vehicles = Vehicle::where('is_active', true)->with('location')->get();

        $vehicleStockMap = Stock::where('location_id', $stockAssignment->to_location_id)
            ->pluck('quantity', 'product_id')
            ->toArray();

        $warehouseStockMap = Stock::where('location_id', $stockAssignment->from_location_id)
            ->pluck('quantity', 'product_id')
            ->toArray();

        return view('stock-assignments.edit', compact(
            'stockAssignment', 'vehicles', 'vehicleStockMap', 'warehouseStockMap'
        ));
    }

    public function update(Request $request, StockAssignment $stockAssignment)
    {
        if ($stockAssignment->status === 'returned') {
            return redirect()->route('stock-assignments.index')
                ->with('error', 'Ye assignment mukammal wapas ho chuki hai, isay edit nahi kiya ja sakta.');
        }

        $request->validate([
            'vehicle_id'       => 'required|exists:vehicles,id',
            'assignment_date'  => 'required|date',
            'items'            => 'required|array|min:1',
            'items.*.quantity' => 'required|numeric|min:0',
            'notes'            => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $stockAssignment) {
            $stockAssignment->load('items');

            $oldToLocationId = (int) $stockAssignment->to_location_id;
            $fromLocationId  = (int) $stockAssignment->from_location_id;

            // ── Vehicle change handling ──
            $vehicleChanged = (int) $request->vehicle_id !== (int) $stockAssignment->vehicle_id;
            $newToLocationId = $oldToLocationId;

            if ($vehicleChanged) {
                $vehicle = Vehicle::findOrFail($request->vehicle_id);

                if (!$vehicle->location_id) {
                    throw ValidationException::withMessages([
                        'vehicle_id' => 'Is gaari ki location set nahi hai. Pehle gaari ki location set karein.',
                    ]);
                }

                $newToLocationId = (int) $vehicle->location_id;

                if ($newToLocationId === $fromLocationId) {
                    throw ValidationException::withMessages([
                        'vehicle_id' => 'Gaari ki location aur warehouse location aik jaisi nahi ho sakti.',
                    ]);
                }

                $conflict = StockAssignment::where('vehicle_id', $vehicle->id)
                    ->where('from_location_id', $fromLocationId)
                    ->whereIn('status', ['completed', 'partial_returned'])
                    ->where('id', '!=', $stockAssignment->id)
                    ->exists();

                if ($conflict) {
                    throw ValidationException::withMessages([
                        'vehicle_id' => 'Is gaari par is warehouse se pehle hi aik active assignment mojood hai. Nayi assignment banayein ya pehle wali mukammal karein.',
                    ]);
                }
            }

            // ── Per-item quantity adjustments ──
            foreach ($stockAssignment->items as $item) {
                if (!isset($request->items[$item->id])) {
                    continue;
                }

                $newQty  = (float) $request->items[$item->id]['quantity'];
                $oldQty  = (float) $item->quantity;
                $returned = (float) ($item->returned_quantity ?? 0);

                $onVehicle = max(0, (float) (Stock::where('location_id', $oldToLocationId)
                    ->where('product_id', $item->product_id)
                    ->value('quantity') ?? 0));
                $bookRemaining = max(0, $oldQty - $returned);
                $actualRemaining = min($bookRemaining, $onVehicle);
                $soldQty = max(0, $bookRemaining - $actualRemaining);

                $minAllowed = $returned + $soldQty;
                if ($newQty < $minAllowed) {
                    throw ValidationException::withMessages([
                        'items' => "Product {$item->product->name} ki quantity {$minAllowed} se kam nahi ho sakti — itni pehle hi bik/wapas ho chuki hai.",
                    ]);
                }

                $delta = $newQty - $oldQty;

                if ($delta > 0) {
                    // Warehouse se aur stock gaari par bhejein (exact move)
                    $this->moveExact($fromLocationId, $oldToLocationId, $item->product_id, $delta, $item->product->name);
                    $this->recordMovement($fromLocationId, $oldToLocationId, $item->product_id, $delta, 'transfer', $stockAssignment->id);
                } elseif ($delta < 0) {
                    // Fazil stock warehouse wapas (exact move — guard ensures it is on vehicle)
                    $backQty = abs($delta);
                    $this->moveExact($oldToLocationId, $fromLocationId, $item->product_id, $backQty, $item->product->name);
                    $this->recordMovement($oldToLocationId, $fromLocationId, $item->product_id, $backQty, 'return', $stockAssignment->id);
                }

                if ($newQty <= 0 && $returned <= 0 && $soldQty <= 0) {
                    $item->delete();
                } else {
                    $item->update(['quantity' => $newQty]);
                }
            }

            // ── Move remaining vehicle stock to the new vehicle location ──
            if ($vehicleChanged && $newToLocationId !== $oldToLocationId) {
                $stockAssignment->load('items');
                foreach ($stockAssignment->items as $item) {
                    $remaining = max(0, (float) $item->remainingQuantity());
                    if ($remaining <= 0) {
                        continue;
                    }
                    $onOldVehicle = max(0, (float) (Stock::where('location_id', $oldToLocationId)
                        ->where('product_id', $item->product_id)
                        ->value('quantity') ?? 0));
                    $moveQty = min($remaining, $onOldVehicle);
                    if ($moveQty <= 0) {
                        continue;
                    }
                    $this->moveExact($oldToLocationId, $newToLocationId, $item->product_id, $moveQty, $item->product->name);
                    $this->recordMovement($oldToLocationId, $newToLocationId, $item->product_id, $moveQty, 'transfer', $stockAssignment->id);
                }
            }

            // ── Recompute status ──
            $stockAssignment->load('items');
            $totalRemaining = $stockAssignment->items->sum(fn ($i) => max(0, (float) $i->remainingQuantity()));
            $totalReturned  = $stockAssignment->items->sum(fn ($i) => (float) ($i->returned_quantity ?? 0));

            $status = 'completed';
            if ($totalRemaining <= 0 && $totalReturned > 0) {
                $status = 'returned';
            } elseif ($totalReturned > 0) {
                $status = 'partial_returned';
            }

            $stockAssignment->update([
                'vehicle_id'      => $request->vehicle_id,
                'to_location_id'  => $newToLocationId,
                'assignment_date' => $request->assignment_date,
                'notes'           => $request->notes,
                'status'          => $status,
            ]);
        });

        return redirect()->route('stock-assignments.show', $stockAssignment)
            ->with('success', 'Stock assignment update ho gayi!');
    }

    /**
     * Exact stock move with row locks — edit ke liye capped move kafi nahi,
     * jitna manga hai utna hi move hona chahiye warna error.
     */
    private function moveExact(int $fromLocationId, int $toLocationId, int $productId, float $qty, ?string $productName = null): void
    {
        if ($qty <= 0) {
            return;
        }

        $source = Stock::firstOrCreate(
            ['location_id' => $fromLocationId, 'product_id' => $productId],
            ['quantity' => 0]
        );
        $source = Stock::where('id', $source->id)->lockForUpdate()->first();

        if ((float) $source->quantity < $qty) {
            throw ValidationException::withMessages([
                'items' => "Product {$productName} ka stock kam hai. Available: {$source->quantity}, chahiye: {$qty}.",
            ]);
        }

        $dest = Stock::firstOrCreate(
            ['location_id' => $toLocationId, 'product_id' => $productId],
            ['quantity' => 0]
        );
        $dest = Stock::where('id', $dest->id)->lockForUpdate()->first();

        $source->decrement('quantity', $qty);
        $dest->increment('quantity', $qty);
    }

    private function recordMovement(int $fromLocationId, int $toLocationId, int $productId, float $qty, string $type, int $assignmentId): void
    {
        StockMovement::create([
            'from_location_id' => $fromLocationId,
            'to_location_id'   => $toLocationId,
            'product_id'       => $productId,
            'quantity'         => $qty,
            'type'             => $type,
            'reference_type'   => StockAssignment::class,
            'reference_id'     => $assignmentId,
            'created_by'       => auth()->id(),
        ]);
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