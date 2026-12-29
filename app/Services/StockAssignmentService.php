<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Stock;
use App\Models\StockAssignment;
use App\Models\StockAssignmentItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Stock assignment + stock return ka shared logic.
 *
 * Online StockAssignmentController aur Main/Driver Offline sync dono
 * yahi istemal karte hain.
 *
 * Policies:
 *   assignStock partial=false (online) — stock kam ho to error (purana behavior,
 *     available = quantity).
 *   assignStock partial=true (offline) — jitna available hai (quantity −
 *     reserved) utna assign hota hai, kami 'shortfalls' mein wapas milti hai
 *     taake caller Admin Review bana sake. Kaam rukta nahi, stock negative
 *     kabhi nahi hota.
 *   processStockReturn — hamesha cap mode: return quantity vehicle par
 *     mojood + book remaining dono se zyada nahi ja sakti; zyada hissa
 *     'excesses' mein wapas milta hai (online main flow pehle bhi cap karta
 *     tha; driver online flow apna strict path rakhta hai).
 */
class StockAssignmentService
{
    /**
     * Warehouse → vehicle stock assign karein.
     *
     * @param array $data from_location_id, vehicle_id, assignment_date,
     *                    items[{product_id, quantity}], notes?
     * @param array $opts partial (bool), client_ref?
     * @return array{assignment: ?StockAssignment, shortfalls: array, moved_total: float}
     */
    public function assignStock(array $data, User $user, array $opts = []): array
    {
        $partial = (bool) ($opts['partial'] ?? false);

        return DB::transaction(function () use ($data, $user, $opts, $partial) {
            $vehicle = Vehicle::findOrFail($data['vehicle_id']);

            if (!$vehicle->location_id) {
                throw ValidationException::withMessages([
                    'vehicle_id' => 'This vehicle has no location assigned. Please set the vehicle\'s location first.',
                ]);
            }

            $toLocationId   = (int) $vehicle->location_id;
            $fromLocationId = (int) $data['from_location_id'];

            if ($toLocationId === $fromLocationId) {
                throw ValidationException::withMessages([
                    'from_location_id' => 'From Location and Vehicle Location cannot be the same.',
                ]);
            }

            // Pehle har item ki availability lock karke check karein
            $plan       = [];
            $shortfalls = [];
            $movedTotal = 0.0;

            foreach ($data['items'] as $item) {
                $productId = (int) $item['product_id'];
                // Quantity carton (wholesale) mein di ho to base pieces/kg mein convert;
                // unit_type na ho to purana behaviour: quantity base hi hai.
                $product = Product::find($productId);
                $qty = $product
                    ? $product->toBaseQuantity((float) $item['quantity'], $item['unit_type'] ?? 'retail')
                    : (float) $item['quantity'];
                if ($qty <= 0) {
                    continue;
                }

                $stock = Stock::firstOrCreate(
                    ['location_id' => $fromLocationId, 'product_id' => $productId],
                    ['quantity' => 0]
                );
                $stock = Stock::where('id', $stock->id)->lockForUpdate()->first();

                $available = $partial
                    ? max(0.0, (float) $stock->quantity - (float) $stock->reserved_quantity)
                    : (float) $stock->quantity;

                if ($qty > $available + 0.0001) {
                    if (!$partial) {
                        throw ValidationException::withMessages([
                            'items' => "Not enough stock at source for product #{$productId}. Available: {$available}.",
                        ]);
                    }
                    $shortfalls[] = [
                        'product_id'    => $productId,
                        'requested_qty' => $qty,
                        'available_qty' => round($available, 2),
                        'shortfall_qty' => round($qty - $available, 2),
                    ];
                    $qty = $available;
                }

                $plan[] = ['product_id' => $productId, 'quantity' => round($qty, 2), 'stock' => $stock];
                $movedTotal += $qty;
            }

            if ($movedTotal <= 0) {
                if (!$partial) {
                    throw ValidationException::withMessages([
                        'items' => 'Koi valid item select nahi kiya gaya.',
                    ]);
                }
                return ['assignment' => null, 'shortfalls' => $shortfalls, 'moved_total' => 0.0];
            }

            // Existing active assignment (vehicle + warehouse) reuse karein
            $assignment = StockAssignment::where('vehicle_id', $vehicle->id)
                ->where('from_location_id', $fromLocationId)
                ->whereIn('status', ['completed', 'partial_returned'])
                ->latest('id')
                ->first();

            $wasUpdated = false;
            if ($assignment) {
                $wasUpdated  = true;
                $mergedNotes = trim((string) ($assignment->notes ?? ''));
                if (!empty($data['notes'])) {
                    $mergedNotes = trim($mergedNotes . ($mergedNotes !== '' ? "\n" : '') . $data['notes']);
                }
                $assignment->update([
                    'assignment_date' => $data['assignment_date'],
                    'status'          => 'completed',
                    'notes'           => $mergedNotes !== '' ? $mergedNotes : null,
                    'client_ref'      => $assignment->client_ref ?? ($opts['client_ref'] ?? null),
                ]);
            } else {
                $assignment = StockAssignment::create([
                    'assignment_no'    => 'SA-' . strtoupper(uniqid()),
                    'from_location_id' => $fromLocationId,
                    'to_location_id'   => $toLocationId,
                    'vehicle_id'       => $vehicle->id,
                    'assignment_date'  => $data['assignment_date'],
                    'notes'            => $data['notes'] ?? null,
                    'status'           => 'completed',
                    'created_by'       => $user->id,
                    'client_ref'       => $opts['client_ref'] ?? null,
                ]);
            }

            foreach ($plan as $line) {
                $qty = $line['quantity'];
                if ($qty <= 0) {
                    continue;
                }
                $productId = $line['product_id'];
                $stock     = $line['stock'];

                $liveOnVehicle = max(0.0, (float) (Stock::where('location_id', $toLocationId)
                    ->where('product_id', $productId)
                    ->value('quantity') ?? 0));

                $existingItem = StockAssignmentItem::where('stock_assignment_id', $assignment->id)
                    ->where('product_id', $productId)
                    ->first();

                if ($existingItem) {
                    $existingItem->update([
                        'quantity' => (float) ($existingItem->returned_quantity ?? 0) + $liveOnVehicle + $qty,
                    ]);
                } else {
                    StockAssignmentItem::create([
                        'stock_assignment_id' => $assignment->id,
                        'product_id'          => $productId,
                        'quantity'            => $qty,
                        'returned_quantity'   => 0,
                    ]);
                }

                // Locked exact move (plan pehle hi availability check kar chuka hai)
                $dest = Stock::firstOrCreate(
                    ['location_id' => $toLocationId, 'product_id' => $productId],
                    ['quantity' => 0]
                );
                $dest = Stock::where('id', $dest->id)->lockForUpdate()->first();

                $stock->decrement('quantity', $qty);
                $dest->increment('quantity', $qty);

                StockMovement::create([
                    'from_location_id' => $fromLocationId,
                    'to_location_id'   => $toLocationId,
                    'product_id'       => $productId,
                    'quantity'         => $qty,
                    'type'             => 'transfer',
                    'reference_type'   => StockAssignment::class,
                    'reference_id'     => $assignment->id,
                    'created_by'       => $user->id,
                    'client_ref'       => $opts['client_ref'] ?? null,
                ]);
            }

            return [
                'assignment'  => $assignment->fresh(),
                'shortfalls'  => $shortfalls,
                'moved_total' => round($movedTotal, 2),
                'was_updated' => $wasUpdated,
            ];
        });
    }

    /**
     * Vehicle se warehouse stock wapas lein (cap mode).
     *
     * @param array $items [{assignment_item_id?, product_id?, quantity}]
     * @param array $opts  client_ref?
     * @return array{moved: array, excesses: array, moved_total: float}
     */
    public function processStockReturn(StockAssignment $assignment, array $items, User $user, array $opts = []): array
    {
        return DB::transaction(function () use ($assignment, $items, $user, $opts) {
            $assignment = StockAssignment::with('items')->lockForUpdate()->findOrFail($assignment->id);

            $moved     = [];
            $excesses  = [];
            $movedTotal = 0.0;

            foreach ($items as $itemData) {
                $qty = (float) ($itemData['quantity'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }

                $item = $this->resolveAssignmentItem($assignment, $itemData);
                if (!$item) {
                    continue;
                }

                $onVehicle = max(0.0, (float) (Stock::where('location_id', $assignment->to_location_id)
                    ->where('product_id', $item->product_id)
                    ->value('quantity') ?? 0));
                $maxReturnable = min($onVehicle, max(0.0, (float) $item->remainingQuantity()));

                $moveQty = $qty;
                if ($qty > $maxReturnable + 0.0001) {
                    $excesses[] = [
                        'assignment_item_id' => $item->id,
                        'product_id'         => $item->product_id,
                        'requested_qty'      => $qty,
                        'available_qty'      => round($maxReturnable, 2),
                        'shortfall_qty'      => round($qty - $maxReturnable, 2),
                    ];
                    $moveQty = $maxReturnable;
                }

                if ($moveQty <= 0) {
                    continue;
                }

                $movedQty = Stock::move(
                    (int) $assignment->to_location_id,
                    (int) $assignment->from_location_id,
                    (int) $item->product_id,
                    $moveQty
                );

                if ($movedQty <= 0) {
                    continue;
                }

                $item->returned_quantity = (float) ($item->returned_quantity ?? 0) + $movedQty;
                $item->save();

                StockMovement::create([
                    'from_location_id' => $assignment->to_location_id,
                    'to_location_id'   => $assignment->from_location_id,
                    'product_id'       => $item->product_id,
                    'quantity'         => $movedQty,
                    'type'             => 'return',
                    'reference_type'   => StockAssignment::class,
                    'reference_id'     => $assignment->id,
                    'created_by'       => $user->id,
                    'client_ref'       => $opts['client_ref'] ?? null,
                ]);

                $moved[] = [
                    'assignment_item_id' => $item->id,
                    'product_id'         => $item->product_id,
                    'quantity'           => round($movedQty, 2),
                ];
                $movedTotal += $movedQty;
            }

            // Status dobara calculate karein (online processReturn wala logic)
            if ($movedTotal > 0) {
                $assignment->load('items');
                $totalLeftOnVehicle = 0.0;
                foreach ($assignment->items as $item) {
                    $onVehicle = max(0.0, (float) (Stock::where('location_id', $assignment->to_location_id)
                        ->where('product_id', $item->product_id)
                        ->value('quantity') ?? 0));
                    $totalLeftOnVehicle += min($onVehicle, max(0.0, (float) $item->remainingQuantity()));
                }

                if ($totalLeftOnVehicle <= 0) {
                    $assignment->update(['status' => 'returned']);
                } else {
                    $assignment->update(['status' => 'partial_returned']);
                }
            }

            return [
                'moved'       => $moved,
                'excesses'    => $excesses,
                'moved_total' => round($movedTotal, 2),
            ];
        });
    }

    private function resolveAssignmentItem(StockAssignment $assignment, array $itemData): ?StockAssignmentItem
    {
        if (!empty($itemData['assignment_item_id']) && is_numeric($itemData['assignment_item_id'])) {
            return $assignment->items->find((int) $itemData['assignment_item_id']);
        }

        if (!empty($itemData['product_id']) && is_numeric($itemData['product_id'])) {
            return $assignment->items->firstWhere('product_id', (int) $itemData['product_id']);
        }

        return null;
    }
}
