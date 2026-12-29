<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sale banane ki core logic — online POS (SaleController) aur Main
 * Offline sync (MainOfflineController) dono isi ko istemal karte hain,
 * taake totals / due / stock deduction ka behaviour aik hi jagah rahe.
 *
 * Caller ki zimmedari: input validate karna aur customer / location /
 * product IDs ko tenant-scope mein resolve karna. Yeh service sirf
 * record banati hai.
 *
 * Options:
 *   floor_stock (bool, default false)
 *     false = online POS behaviour: stock row ho to poori quantity
 *             decrement (purana behaviour, bilkul waisa hi).
 *     true  = offline sync behaviour: stock row lock hoti hai,
 *             available = quantity - reserved_quantity, sirf
 *             min(available, qty) deduct hota hai — stock kabhi
 *             negative nahi jata. Kami (shortfall) wapas milti hai
 *             taake caller Admin Review row bana sake.
 *   client_ref (?string) — offline idempotency key, sales.client_ref mein save hota hai.
 *   sale_date (?string Y-m-d) — offline bill ki asal tareekh; null ho to aaj.
 *
 * Returns: ['sale' => Sale, 'shortfalls' => [product_id, location_id,
 *           requested_qty, available_qty, shortfall_qty]...]
 * (shortfalls sirf floor_stock mode mein bharte hain)
 */
class SaleService
{
    public function createSale(array $data, User $user, array $options = []): array
    {
        $floorStock = (bool) ($options['floor_stock'] ?? false);
        $clientRef  = $options['client_ref'] ?? null;
        $saleDate   = $options['sale_date'] ?? null;

        $sale       = null;
        $shortfalls = [];

        DB::transaction(function () use ($data, $user, $floorStock, $clientRef, $saleDate, &$sale, &$shortfalls) {
            // Invoice numbers INV-01, INV-02 ... pattern se chalte hain.
            // Purani history (INV-uniqid wali) rename nahi hoti; sequence
            // sirf numeric INV-<number> walon se aage barhta hai.
            $maxInvoice = 0;
            foreach (Sale::withoutGlobalScopes()->where('invoice_no', 'LIKE', 'INV-%')->pluck('invoice_no') as $existing) {
                if (preg_match('/^INV-(\d+)$/', (string) $existing, $m)) {
                    $maxInvoice = max($maxInvoice, (int) $m[1]);
                }
            }
            $invoiceNo = 'INV-' . str_pad((string) ($maxInvoice + 1), 2, '0', STR_PAD_LEFT);

            $customerId = $data['customer_id'] ?? null;
            if (empty($customerId)) {
                $walkIn = Customer::firstOrCreate(
                    ['name' => 'Walk-in Customer', 'type' => 'retail'],
                    ['is_active' => true]
                );
                $customerId = $walkIn->id;
            }

            $subTotal = 0;
            foreach ($data['items'] as $item) {
                $subTotal += ((float) $item['quantity'] * (float) $item['unit_price']);
            }

            $discount    = min((float) ($data['discount'] ?? 0), $subTotal);
            $finalAmount = round($subTotal - $discount, 2);

            $paidAmount  = min((float) ($data['paid_amount'] ?? 0), $finalAmount);
            $dueAmount   = round($finalAmount - $paidAmount, 2);

            $paymentType = $dueAmount <= 0 ? 'cash' : 'credit';

            $customer      = Customer::find($customerId);
            $customerPhone = $data['customer_phone'] ?? $customer?->phone ?? null;
            $customerEmail = $data['customer_email'] ?? $customer?->email ?? null;

            $sale = Sale::create([
                'invoice_no'      => $invoiceNo,
                'client_ref'      => $clientRef,
                'customer_id'     => $customerId,
                'customer_phone'  => $customerPhone,
                'customer_email'  => $customerEmail,
                'whatsapp_number' => $customerPhone,
                'location_id'     => $data['location_id'],
                'type'            => $data['type'] ?? 'retail',
                'sub_total'       => $subTotal,
                'discount'        => $discount,
                'total_amount'    => $finalAmount,
                'paid_amount'     => $paidAmount,
                'due_amount'      => $dueAmount,
                'payment_type'    => $paymentType,
                'notes'           => $data['notes'] ?? null,
                'sale_date'       => $saleDate ?: today(),
                'created_by'      => $user->id,
            ]);

            // Floor mode mein aik product ki multiple lines aggregate hoti hain
            // taake Admin Review mein har product ki aik saaf row bane.
            $perProduct = [];

            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $qty     = (float) $item['quantity'];
                $price   = (float) $item['unit_price'];
                // Stock base (pieces/kg) mein hai: wholesale carton convert hoga,
                // retail pieces/kg seedha kam hoga. Invoice quantity waisi hi rahegi.
                $baseQty = $product->toBaseQuantity($qty, $data['type'] ?? 'retail');
                if ($product->baseIsPieces() && abs($baseQty - round($baseQty)) > 0.001) {
                    throw ValidationException::withMessages([
                        'items' => $product->name . ' pieces mein hai — quantity poora number likhein, decimal pieces nahi chalenge.',
                    ]);
                }

                SaleItem::create([
                    'sale_id'    => $sale->id,
                    'product_id' => $item['product_id'],
                    'quantity'   => $qty,
                    'unit'       => ($data['type'] ?? 'retail') === 'retail' ? $product->unit : $product->wholesale_unit,
                    'unit_price' => $price,
                    'total'      => $qty * $price,
                ]);

                if (!$floorStock) {
                    // Online POS behaviour (purana, bilkul waisa hi)
                    $stock = Stock::where('location_id', $data['location_id'])
                        ->where('product_id', $item['product_id'])
                        ->first();

                    if ($stock) {
                        $stock->decrement('quantity', $baseQty);
                    }

                    StockMovement::create([
                        'from_location_id' => $data['location_id'],
                        'product_id'       => $item['product_id'],
                        'quantity'         => $baseQty,
                        'type'             => 'sale',
                        'reference_type'   => Sale::class,
                        'reference_id'     => $sale->id,
                        'created_by'       => $user->id,
                    ]);

                    continue;
                }

                // ── Offline floor mode: lock, available se zyada deduct kabhi nahi ──
                $stock = Stock::where('location_id', $data['location_id'])
                    ->where('product_id', $item['product_id'])
                    ->lockForUpdate()
                    ->first();

                if (!$stock) {
                    $stock = Stock::create([
                        'location_id'       => $data['location_id'],
                        'product_id'        => $item['product_id'],
                        'quantity'          => 0,
                        'reserved_quantity' => 0,
                    ]);
                }

                $available = max(0.0, round((float) $stock->quantity - (float) $stock->reserved_quantity, 2));
                $deduct    = round(min($available, $baseQty), 2);

                $pid = (int) $item['product_id'];
                if (!isset($perProduct[$pid])) {
                    $perProduct[$pid] = [
                        'product_id'    => $pid,
                        'location_id'   => (int) $data['location_id'],
                        'requested_qty' => 0.0,
                        'available_qty' => $available,
                        'deducted_qty'  => 0.0,
                    ];
                }
                $perProduct[$pid]['requested_qty'] = round($perProduct[$pid]['requested_qty'] + $baseQty, 2);
                $perProduct[$pid]['deducted_qty']  = round($perProduct[$pid]['deducted_qty'] + $deduct, 2);

                if ($deduct > 0) {
                    // quantity seedha set karein (decrement race-safe hai lekin
                    // lock ke andar exact floor value yahi hai)
                    $stock->quantity = round((float) $stock->quantity - $deduct, 2);
                    $stock->save();

                    StockMovement::create([
                        'from_location_id' => $data['location_id'],
                        'product_id'       => $item['product_id'],
                        'quantity'         => $deduct,
                        'type'             => 'sale',
                        'reference_type'   => Sale::class,
                        'reference_id'     => $sale->id,
                        'created_by'       => $user->id,
                        'notes'            => $deduct < $baseQty
                            ? 'Offline sync: stock kam tha — ' . $deduct . ' deduct hua, ' . round($baseQty - $deduct, 2) . ' shortfall Admin Review mein gaya.'
                            : 'Offline sync sale',
                    ]);
                }
            }

            foreach ($perProduct as $row) {
                $shortfall = round($row['requested_qty'] - $row['deducted_qty'], 2);
                if ($shortfall > 0.004) {
                    $shortfalls[] = [
                        'product_id'    => $row['product_id'],
                        'location_id'   => $row['location_id'],
                        'requested_qty' => $row['requested_qty'],
                        'available_qty' => $row['available_qty'],
                        'shortfall_qty' => $shortfall,
                    ];
                }
            }
        });

        return ['sale' => $sale, 'shortfalls' => $shortfalls];
    }
}
