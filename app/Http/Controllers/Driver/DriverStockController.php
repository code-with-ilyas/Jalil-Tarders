<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\StockAssignment;
use App\Models\StockAssignmentItem;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DriverStockController extends Controller
{
    /**
     * Get the driver's vehicle + assigned stock assignments.
     * Assumes: users table has `vehicle_id`, or a Vehicle model has `driver_id`.
     * Adjust the relationship below to match YOUR schema.
     */
    private function getDriverAssignments()
    {
        $user = auth()->user();

        // Adjust this to your actual relationship. Examples:
        // Option A: $vehicle = $user->vehicle;                       (User hasOne Vehicle)
        // Option B: $vehicle = \App\Models\Vehicle::where('driver_id', $user->id)->first();
        $vehicle = $user->vehicle
            ?? \App\Models\Vehicle::where('driver_id', $user->id)->first();

        if (!$vehicle) {
            return collect();
        }

        return StockAssignment::with(['fromLocation', 'toLocation', 'vehicle', 'items.product'])
            ->where('vehicle_id', $vehicle->id)
            ->latest()
            ->get();
    }

    public function index()
    {
        $assignments = $this->getDriverAssignments();
        return view('driver.stock.index', compact('assignments'));
    }

    public function show(StockAssignment $stockAssignment)
    {
        $this->authorizeDriverOwns($stockAssignment);

        $stockAssignment->load(['fromLocation', 'toLocation', 'vehicle', 'items.product', 'createdBy']);
        return view('driver.stock.show', compact('stockAssignment'));
    }

    public function fullReturn(StockAssignment $stockAssignment)
    {
        $this->authorizeDriverOwns($stockAssignment);

        if ($stockAssignment->status === 'returned') {
            return back()->with('error', 'This assignment is already fully returned.');
        }

        DB::transaction(function () use ($stockAssignment) {
            foreach ($stockAssignment->items as $item) {
                $remaining = (float) $item->remainingQuantity();
                if ($remaining <= 0) continue;

                // Add back to warehouse stock at fromLocation
                $this->addStockBack($stockAssignment->from_location_id, $item->product_id, $remaining);

                $item->returned_quantity = $item->quantity; // fully returned
                $item->save();
            }
            $stockAssignment->status = 'returned';
            $stockAssignment->save();
        });

        return redirect()
            ->route('driver.stock.index')
            ->with('success', 'All remaining stock returned to warehouse successfully.');
    }

    public function returnForm(StockAssignment $stockAssignment)
    {
        $this->authorizeDriverOwns($stockAssignment);

        if ($stockAssignment->status === 'returned') {
            return redirect()->route('driver.stock.index')
                ->with('error', 'This assignment is already fully returned.');
        }

        $stockAssignment->load(['items.product', 'fromLocation']);
        return view('driver.stock.return', compact('stockAssignment'));
    }

    public function partialReturn(Request $request, StockAssignment $stockAssignment)
    {
        $this->authorizeDriverOwns($stockAssignment);

        $request->validate([
            'quantities'   => 'required|array',
            'quantities.*' => 'numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $stockAssignment) {
            $anyReturned = false;

            foreach ($stockAssignment->items as $item) {
                $qty = (float) ($request->quantities[$item->id] ?? 0);
                $remaining = (float) $item->remainingQuantity();

                if ($qty <= 0) continue;
                if ($qty > $remaining) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'quantities' => "Cannot return {$qty} of {$item->product->name} — only {$remaining} remaining.",
                    ]);
                }

                $this->addStockBack($stockAssignment->from_location_id, $item->product_id, $qty);

                $item->returned_quantity = (float) $item->returned_quantity + $qty;
                $item->save();

                $anyReturned = true;
            }

            if (!$anyReturned) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'quantities' => 'Please enter at least one quantity to return.',
                ]);
            }

            // Recalculate status
            $stockAssignment->refresh();
            $allReturned = $stockAssignment->items->every(
                fn ($i) => (float) $i->remainingQuantity() <= 0
            );
            $anyReturnedAlready = $stockAssignment->items->some(
                fn ($i) => (float) ($i->returned_quantity ?? 0) > 0
            );

            $stockAssignment->status = $allReturned
                ? 'returned'
                : ($anyReturnedAlready ? 'partial_returned' : 'completed');
            $stockAssignment->save();
        });

        return redirect()
            ->route('driver.stock.show', $stockAssignment)
            ->with('success', 'Partial return processed successfully.');
    }

    /**
     * Security: driver can only touch their own vehicle's assignment.
     */
    private function authorizeDriverOwns(StockAssignment $assignment): void
    {
        $user = auth()->user();
        $vehicle = $user->vehicle
            ?? \App\Models\Vehicle::where('driver_id', $user->id)->first();

        abort_unless(
            $vehicle && (int) $assignment->vehicle_id === (int) $vehicle->id,
            403,
            'You are not allowed to access this assignment.'
        );
    }

    /**
     * Add quantity back to warehouse stock (adjust to your Stock model shape).
     */
    private function addStockBack(int $locationId, int $productId, float $qty): void
    {
        $stock = Stock::firstOrCreate(
            ['location_id' => $locationId, 'product_id' => $productId],
            ['quantity' => 0]
        );
        $stock->increment('quantity', $qty);
    }
}