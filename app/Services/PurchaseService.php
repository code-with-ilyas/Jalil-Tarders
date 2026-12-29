<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchasePayment;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Purchase ka shared logic — online PurchaseController aur Main Offline
 * sync dono yahi istemal karte hain taake behavior aik jaisa rahe.
 *
 * Automatic stock: product entry one-time hai, purchase mein product
 * dropdown se select hota hai (product_id save hota hai, naam snapshot
 * bhi rehta hai). Purchase save hote hi quantity Main Warehouse ke
 * stock mein automatic plus ho jati hai — manual stock dalne ki
 * zaroorat nahi. Edit par purani quantity ka asar wapas + nayi plus
 * (net delta, guard ke sath), delete par stock wapas kam.
 *
 * Purani purchases (stock_applied = false) ka stock pehle hi manual
 * dala ja chuka hai — un ke edit/delete par stock dobara plus/minus
 * NAHI hota, warna stock double ho jayega.
 *
 * Offline/free-text naam match na kare to purchase rukti nahi, lekin
 * us item ka stock plus nahi hota aur naam unmatched list mein jata
 * hai taake warning di ja sake.
 */
class PurchaseService
{
    /** @var string[] Aakhri create/update mein jin items ka stock plus nahi hua. */
    private array $unmatched = [];

    /** @return string[] */
    public function unmatchedNames(): array
    {
        return $this->unmatched;
    }

    /**
     * @param array $data supplier_id, purchase_date, items[{product_id?,product_name?,quantity,unit?,unit_price}],
     *                    supplier_invoice_no?, notes?
     * @param array $opts client_ref?, paid_amount? (offline: sath payment record ho),
     *                    payment_method?, payment_reference_no?
     */
    public function createPurchase(array $data, User $user, array $opts = []): Purchase
    {
        $this->unmatched = [];

        return DB::transaction(function () use ($data, $user, $opts) {
            $items = $this->resolveItems($data['items']);
            $total = $this->itemsTotal($items);

            $purchase = Purchase::create([
                'purchase_no'         => 'PUR-' . strtoupper(uniqid()),
                'supplier_id'         => $data['supplier_id'],
                'supplier_invoice_no' => $data['supplier_invoice_no'] ?? null,
                'purchase_date'       => $data['purchase_date'],
                'items_summary'       => $this->itemsSummary($items),
                'total_amount'        => $total,
                'paid_amount'         => 0,
                'due_amount'          => $total,
                'status'              => 'unpaid',
                'stock_applied'       => true,
                'notes'               => $data['notes'] ?? null,
                'created_by'          => $user->id,
                'client_ref'          => $opts['client_ref'] ?? null,
            ]);

            $this->saveItems($purchase, $items);
            $this->syncProductCostPrices($items);

            // Stock automatic Main Warehouse mein plus
            $this->adjustMainStock($purchase, $this->aggregateByProduct($items), $user->id, 'Purchase ' . $purchase->purchase_no);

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
     * Purchase edit: items replace, payments waisi hi, due dobara hisaab.
     * Stock sirf tab adjust hota hai jab purchase stock_applied ho
     * (nayi purchase) — net delta guard ke sath, double nahi hota.
     * Purani purchase (manual stock wali) edit par stock nahi chhedta.
     */
    public function updatePurchase(Purchase $purchase, array $data, User $user): Purchase
    {
        $this->unmatched = [];

        return DB::transaction(function () use ($purchase, $data, $user) {
            $purchase = Purchase::with('items')->lockForUpdate()->findOrFail($purchase->id);
            $items = $this->resolveItems($data['items']);
            $total = $this->itemsTotal($items);

            if ($purchase->stock_applied) {
                $oldQty = $this->aggregateByProduct($purchase->items->map(fn ($i) => [
                    'product'  => $i->product_id ? Product::find($i->product_id) : Product::findByPurchaseName($i->product_name),
                    'quantity' => (float) $i->quantity,
                    'unit'     => $i->unit,
                ])->all());
                $newQty = $this->aggregateByProduct($items);

                $delta = [];
                foreach (array_keys($oldQty + $newQty) as $productId) {
                    $diff = round(($newQty[$productId] ?? 0) - ($oldQty[$productId] ?? 0), 2);
                    if ($diff != 0.0) {
                        $delta[$productId] = $diff;
                    }
                }

                // Guard pehle: maal bik/assign ho chuka ho to edit rukega,
                // hisaab kharab nahi hoga (poori transaction rollback).
                $this->adjustMainStock($purchase, $delta, $user->id, 'Purchase edit ' . $purchase->purchase_no);
            }

            $purchase->update([
                'supplier_id'         => $data['supplier_id'],
                'supplier_invoice_no' => $data['supplier_invoice_no'] ?? null,
                'purchase_date'       => $data['purchase_date'],
                'items_summary'       => $this->itemsSummary($items),
                'total_amount'        => $total,
                'notes'               => $data['notes'] ?? null,
            ]);

            // Payments waisi ki waisi; supplier badla ho to payments bhi
            // naye supplier par shift hon taake ledger sahi rahe.
            $purchase->payments()->update(['supplier_id' => $data['supplier_id']]);

            $purchase->items()->delete();
            $this->saveItems($purchase, $items);
            $this->syncProductCostPrices($items);

            $purchase->recalculate();

            return $purchase->refresh();
        });
    }

    /**
     * Purchase delete: stock_applied ho to Main Warehouse se stock
     * wapas kam (guard ke sath). Purani purchase ka manual stock
     * waisa hi rehta hai.
     */
    public function deletePurchase(Purchase $purchase, User $user): void
    {
        DB::transaction(function () use ($purchase, $user) {
            $purchase = Purchase::with('items')->lockForUpdate()->findOrFail($purchase->id);

            if ($purchase->stock_applied) {
                $qty = $this->aggregateByProduct($purchase->items->map(fn ($i) => [
                    'product'  => $i->product_id ? Product::find($i->product_id) : Product::findByPurchaseName($i->product_name),
                    'quantity' => (float) $i->quantity,
                    'unit'     => $i->unit,
                ])->all());

                $delta = array_map(fn ($q) => -1 * $q, $qty);
                $this->adjustMainStock($purchase, $delta, $user->id, 'Purchase delete ' . $purchase->purchase_no);
            }

            $purchase->delete();
        });
    }

    /**
     * Items ko product se jodein: product_id pehle (dropdown), warna
     * naam match (offline free-text). Naam snapshot hamesha save hota hai.
     *
     * @return array<int, array{product:?Product,product_name:string,quantity:float,unit:?string,unit_price:float}>
     */
    public function resolveItems(array $rawItems): array
    {
        $items = [];

        foreach ($rawItems as $item) {
            $product = null;
            if (!empty($item['product_id'])) {
                // Tenant scope khud lagta hai — doosre account ka product nahi milega
                $product = Product::find((int) $item['product_id']);
            }
            if (!$product && !empty($item['product_name'])) {
                $product = Product::findByPurchaseName($item['product_name']);
            }

            $name = $product?->name ?? trim((string) ($item['product_name'] ?? ''));
            if (!$product && $name !== '') {
                $this->unmatched[] = $name;
            }

            $unit = !empty($item['unit']) ? $item['unit'] : ($product?->wholesale_unit ?: $product?->unit);
            $items[] = [
                'product'      => $product,
                'product_name' => $name,
                'quantity'     => (float) $item['quantity'],
                // Stock hamesha base (pieces/kg) mein: carton quantity convert hogi
                'base_quantity' => $product ? $product->toBaseQuantity((float) $item['quantity'], $unit) : (float) $item['quantity'],
                'unit'         => $unit,
                'unit_price'   => (float) $item['unit_price'],
            ];
        }

        return $items;
    }

    /** Purchase ki latest khareed qeemat product ki Cost Price bana dein. */
    public function syncProductCostPrices(array $items): void
    {
        foreach ($items as $item) {
            $product = $item['product']
                ?? (!empty($item['product_id']) ? Product::find((int) $item['product_id']) : null)
                ?? Product::findByPurchaseName($item['product_name'] ?? null);
            if ($product) {
                // Cost hamesha per base unit (per piece/kg): carton Rs.1200 / 12 = Rs.100
                $factor = $product->isWholesaleUnit($item['unit'] ?? null) ? $product->unitFactor() : 1.0;
                $product->update(['cost_price' => round((float) $item['unit_price'] / $factor, 2)]);
            }
        }
    }

    private function saveItems(Purchase $purchase, array $items): void
    {
        foreach ($items as $item) {
            PurchaseItem::create([
                'purchase_id'  => $purchase->id,
                'product_id'   => $item['product']?->id,
                'product_name' => $item['product_name'],
                'quantity'     => $item['quantity'],
                'unit'         => $item['unit'] ?? null,
                'unit_price'   => $item['unit_price'],
                'total'        => round($item['quantity'] * $item['unit_price'], 2),
            ]);
        }
    }

    /** @return array<int,float> product_id => kul quantity */
    private function aggregateByProduct(array $items): array
    {
        $qty = [];
        foreach ($items as $item) {
            $product = $item['product'] ?? null;
            if (!$product) {
                continue;
            }
            $baseQty = $item['base_quantity'] ?? $product->toBaseQuantity((float) $item['quantity'], $item['unit'] ?? null);
            $qty[$product->id] = round(($qty[$product->id] ?? 0) + (float) $baseQty, 2);
        }

        return $qty;
    }

    /**
     * Main Warehouse stock delta se adjust karein (plus ya minus),
     * StockMovement history ke sath. Minus par guard: available
     * (quantity − reserved) se zyada kam nahi hoga.
     *
     * @param array<int,float> $delta product_id => delta
     */
    private function adjustMainStock(Purchase $purchase, array $delta, int $userId, string $note): void
    {
        $delta = array_filter($delta, fn ($d) => round((float) $d, 2) != 0.0);
        if (empty($delta)) {
            return;
        }

        $main = Location::mainWarehouse();
        if (!$main) {
            // Main Warehouse hi nahi — purchase rukegi nahi, warning jayegi
            $this->unmatched[] = 'Main Warehouse nahi mila, stock plus nahi hua';
            return;
        }

        foreach ($delta as $productId => $diff) {
            $diff = round((float) $diff, 2);
            $stock = Stock::firstOrCreate(
                ['location_id' => $main->id, 'product_id' => $productId],
                ['quantity' => 0]
            );
            $stock = Stock::where('id', $stock->id)->lockForUpdate()->first();

            if ($diff < 0) {
                $available = (float) $stock->quantity - (float) ($stock->reserved_quantity ?? 0);
                if (abs($diff) > $available) {
                    $product = Product::find($productId);
                    throw ValidationException::withMessages([
                        'items' => 'Product ' . ($product?->name ?? $productId) . ' ka Main Warehouse stock sirf '
                            . rtrim(rtrim(number_format($available, 2), '0'), '.')
                            . ' hai — maal bik/assign ho chuka hai, pehle stock check karein. Purchase change nahi hua.',
                    ]);
                }
            }

            if ($diff > 0) {
                $stock->increment('quantity', $diff);
            } else {
                $stock->decrement('quantity', abs($diff));
            }

            StockMovement::create([
                'from_location_id' => $diff < 0 ? $main->id : null,
                'to_location_id'   => $diff > 0 ? $main->id : null,
                'product_id'       => $productId,
                'quantity'         => abs($diff),
                'type'             => $diff > 0 ? 'purchase' : 'purchase_reversal',
                'reference_type'   => Purchase::class,
                'reference_id'     => $purchase->id,
                'created_by'       => $userId,
                'notes'            => $note,
            ]);
        }
    }

    private function itemsTotal(array $items): float
    {
        $total = 0.0;
        foreach ($items as $item) {
            $total += $item['quantity'] * $item['unit_price'];
        }

        return round($total, 2);
    }

    private function itemsSummary(array $items): string
    {
        return collect($items)
            ->map(fn ($i) => $i['quantity'] . ($i['unit'] ?? '') . ' ' . $i['product_name'])
            ->implode(', ');
    }
}
