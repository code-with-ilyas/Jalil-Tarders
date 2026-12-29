<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sale return banane ka shared logic — online SaleReturnController::store
 * aur Main Offline sync dono yahi istemal karte hain.
 *
 * Do mode hain:
 *   strict (online)  — quantity returnable se zyada ho to error (purana behavior)
 *   cap    (offline) — jitni returnable hai utni return record hoti hai,
 *                      zyada hissa 'excesses' mein wapas milta hai taake
 *                      caller Admin Review bana sake. Kaam rukta nahi.
 *
 * Stock sale ki location par wapas barhta hai aur sale ki due
 * max(0, total − paid − Σ returns) se recalculate hoti hai.
 */
class SaleReturnService
{
    /**
     * @param array $items [{sale_item_id?, product_id?, quantity}]
     *                     Offline-queued sale ke items ke sale_item_id device ko
     *                     maloom nahi hote, is liye product_id se bhi resolve hota hai.
     * @param array $opts  cap_excess (bool), client_ref?
     * @return array{return: ?SaleReturn, excesses: array, total: float}
     */
    public function createReturn(Sale $sale, array $items, string $refundMethod, ?string $notes, User $user, array $opts = []): array
    {
        $capExcess = (bool) ($opts['cap_excess'] ?? false);

        return DB::transaction(function () use ($sale, $items, $refundMethod, $notes, $user, $opts, $capExcess) {
            $sale = Sale::with('items')->lockForUpdate()->findOrFail($sale->id);

            // Pehle saari lines resolve + validate karein (koi change nahi yet)
            $lines    = [];
            $excesses = [];

            foreach ($items as $itemData) {
                $qty = (float) ($itemData['quantity'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }

                $saleItems = $this->resolveSaleItems($sale, $itemData);
                if ($saleItems->isEmpty()) {
                    if ($capExcess) {
                        continue;
                    }
                    throw ValidationException::withMessages([
                        'items' => 'Return item is sale ka hissa nahi hai.',
                    ]);
                }

                // Aik product ki kai sale lines hon to returnable jama karke
                // lines par tartib se lagayein
                $remaining = $qty;
                $totalReturnable = 0.0;
                foreach ($saleItems as $saleItem) {
                    $totalReturnable += max(0.0, (float) $saleItem->quantity - (float) $sale->getReturnedQuantity($saleItem->id));
                }

                if ($qty > $totalReturnable + 0.0001) {
                    if (!$capExcess) {
                        $productName = $saleItems->first()->product->name ?? 'Product';
                        throw ValidationException::withMessages([
                            'items' => "Product {$productName} ki return quantity zyada hai. Sirf {$totalReturnable} return ho sakti hai.",
                        ]);
                    }
                    $excesses[] = [
                        'sale_item_id' => $saleItems->first()->id,
                        'product_id'   => $saleItems->first()->product_id,
                        'requested_qty' => $qty,
                        'available_qty' => round($totalReturnable, 2),
                        'shortfall_qty' => round($qty - $totalReturnable, 2),
                    ];
                    $remaining = $totalReturnable;
                }

                foreach ($saleItems as $saleItem) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $returnable = max(0.0, (float) $saleItem->quantity - (float) $sale->getReturnedQuantity($saleItem->id));
                    $take = min($remaining, $returnable);
                    if ($take <= 0) {
                        continue;
                    }
                    $lines[] = ['saleItem' => $saleItem, 'qty' => round($take, 2)];
                    $remaining -= $take;
                }
            }

            $totalReturnAmount = 0.0;
            foreach ($lines as $line) {
                $totalReturnAmount += $line['qty'] * (float) $line['saleItem']->unit_price;
            }
            $totalReturnAmount = round($totalReturnAmount, 2);

            if ($totalReturnAmount <= 0) {
                if ($capExcess) {
                    return ['return' => null, 'excesses' => $excesses, 'total' => 0.0];
                }
                throw ValidationException::withMessages([
                    'items' => 'Koi valid item select nahi kiya gaya.',
                ]);
            }

            $saleReturn = SaleReturn::create([
                'return_no'           => 'RTN-' . strtoupper(uniqid()),
                'sale_id'             => $sale->id,
                'customer_id'         => $sale->customer_id,
                'location_id'         => $sale->location_id,
                'total_return_amount' => $totalReturnAmount,
                'refund_method'       => $refundMethod,
                'notes'               => $notes,
                'created_by'          => $user->id,
                'client_ref'          => $opts['client_ref'] ?? null,
            ]);

            foreach ($lines as $line) {
                $saleItem = $line['saleItem'];
                $qty      = $line['qty'];

                SaleReturnItem::create([
                    'sale_return_id' => $saleReturn->id,
                    'sale_item_id'   => $saleItem->id,
                    'product_id'     => $saleItem->product_id,
                    'quantity'       => $qty,
                    'unit_price'     => $saleItem->unit_price,
                    'total'          => round($qty * (float) $saleItem->unit_price, 2),
                ]);

                // Return quantity sale wali unit mein hai; stock base mein barhega
                $product = \App\Models\Product::find($saleItem->product_id);
                $baseQty = $product ? $product->toBaseQuantity($qty, $sale->type ?? 'retail') : $qty;
                $stock = Stock::firstOrCreate(
                    ['location_id' => $sale->location_id, 'product_id' => $saleItem->product_id],
                    ['quantity' => 0]
                );
                $stock = Stock::where('id', $stock->id)->lockForUpdate()->first();
                $stock->increment('quantity', $baseQty);

                StockMovement::create([
                    'to_location_id' => $sale->location_id,
                    'product_id'     => $saleItem->product_id,
                    'quantity'       => $baseQty,
                    'type'           => 'return',
                    'reference_type' => SaleReturn::class,
                    'reference_id'   => $saleReturn->id,
                    'created_by'     => $user->id,
                    'notes'          => 'Sale Return against ' . $sale->invoice_no,
                ]);
            }

            $this->recalculateSaleDue($sale);

            return ['return' => $saleReturn->fresh(), 'excesses' => $excesses, 'total' => $totalReturnAmount];
        });
    }

    /** Item ko sale lines se resolve karein: sale_item_id pehle, warna product_id. */
    private function resolveSaleItems(Sale $sale, array $itemData)
    {
        if (!empty($itemData['sale_item_id']) && is_numeric($itemData['sale_item_id'])) {
            $item = $sale->items->find((int) $itemData['sale_item_id']);
            return $item ? collect([$item]) : collect();
        }

        if (!empty($itemData['product_id']) && is_numeric($itemData['product_id'])) {
            return $sale->items->where('product_id', (int) $itemData['product_id'])->values();
        }

        return collect();
    }

    /** Sale ki due: total − paid − tamam returns (kabhi negative nahi). */
    public function recalculateSaleDue(Sale $sale): void
    {
        $returnsTotal = (float) SaleReturn::where('sale_id', $sale->id)->sum('total_return_amount');

        $sale->update([
            'due_amount' => max(0, (float) $sale->total_amount - (float) $sale->paid_amount - $returnsTotal),
        ]);
    }
}
