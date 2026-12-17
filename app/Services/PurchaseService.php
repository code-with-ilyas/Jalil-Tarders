<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchasePayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Purchase banane ka shared logic — online PurchaseController::store aur
 * Main Offline sync dono yahi istemal karte hain taake behavior aik jaisa rahe.
 *
 * Yaad rahe: purchases stock NAHI barhatin aur items free-text product
 * names hote hain (koi receive step nahi). Naam match ho to product ki
 * cost_price latest unit price se update ho jati hai. Supplier due
 * Purchase::recalculate() se banta hai.
 */
class PurchaseService
{
    /**
     * @param array $data supplier_id, purchase_date, items[{product_name,quantity,unit?,unit_price}],
     *                    supplier_invoice_no?, notes?
     * @param array $opts client_ref?, paid_amount? (offline: sath payment record ho),
     *                    payment_method?, payment_reference_no?
     */
    public function createPurchase(array $data, User $user, array $opts = []): Purchase
    {
        return DB::transaction(function () use ($data, $user, $opts) {
            $items = $data['items'];

            $total = 0.0;
            foreach ($items as $item) {
                $total += (float) $item['quantity'] * (float) $item['unit_price'];
            }
            $total = round($total, 2);

            $summary = collect($items)
                ->map(fn ($i) => $i['quantity'] . ($i['unit'] ?? '') . ' ' . $i['product_name'])
                ->implode(', ');

            $purchase = Purchase::create([
                'purchase_no'         => 'PUR-' . strtoupper(uniqid()),
                'supplier_id'         => $data['supplier_id'],
                'supplier_invoice_no' => $data['supplier_invoice_no'] ?? null,
                'purchase_date'       => $data['purchase_date'],
                'items_summary'       => $summary,
                'total_amount'        => $total,
                'paid_amount'         => 0,
                'due_amount'          => $total,
                'status'              => 'unpaid',
                'notes'               => $data['notes'] ?? null,
                'created_by'          => $user->id,
                'client_ref'          => $opts['client_ref'] ?? null,
            ]);

            foreach ($items as $item) {
                PurchaseItem::create([
                    'purchase_id'  => $purchase->id,
                    'product_name' => $item['product_name'],
                    'quantity'     => $item['quantity'],
                    'unit'         => $item['unit'] ?? null,
                    'unit_price'   => $item['unit_price'],
                    'total'        => round((float) $item['quantity'] * (float) $item['unit_price'], 2),
                ]);
            }

            $this->syncProductCostPrices($items);

            // Offline purchase ke sath fori payment bhi record ho sakti hai
            $paidAmount = round((float) ($opts['paid_amount'] ?? 0), 2);
            if ($paidAmount > 0) {
                PurchasePayment::create([
                    'purchase_id'    => $purchase->id,
                    'supplier_id'    => $purchase->supplier_id,
                    'amount'         => $paidAmount,
                    'payment_method' => $opts['payment_method'] ?? 'cash',
                    'reference_no'   => $opts['payment_reference_no'] ?? null,
                    'paid_at'        => $data['purchase_date'],
                    'notes'          => 'Offline purchase ke sath payment',
                    'created_by'     => $user->id,
                ]);

                $purchase->recalculate();
                $purchase->refresh();
            }

            return $purchase;
        });
    }

    /**
     * Purchase ki latest khareed qeemat product ki Cost Price bana dein
     * (naam match ho to) — taake profit report asal cost par chale.
     */
    public function syncProductCostPrices(array $items): void
    {
        foreach ($items as $item) {
            $product = Product::findByPurchaseName($item['product_name'] ?? null);
            if ($product) {
                $product->update(['cost_price' => $item['unit_price']]);
            }
        }
    }
}
