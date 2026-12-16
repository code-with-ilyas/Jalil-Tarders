<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleReturnController extends Controller
{
    // ═══════════════════════════════════════════════════════════
    // 🛡️ SECURITY: Driver can only access their own returns
    // ═══════════════════════════════════════════════════════════
    private function authorizeReturnAccess(SaleReturn $return)
    {
        $user = auth()->user();

        // Driver can only see returns from their own sales
        if ($user->hasRole('Driver')) {
            if ((int) ($return->sale?->driver_id) !== (int) $user->id) {
                abort(403, 'Aap sirf apni returns dekh sakte hain.');
            }
            return;
        }

        // Admin, Shopkeeper, Cashier, Salesman or any role with 'view sale returns'
        if ($user->hasAnyRole(['Admin', 'Shopkeeper']) || $user->can('view sale returns')) {
            return;
        }

        abort(403);
    }

    public function index(Request $request)
    {
        $user  = auth()->user();
        $query = SaleReturn::with('sale.driver', 'sale.customer', 'customer', 'createdBy', 'items.product');

        // ═══════════════════════════════════════════════════════════
        // 🛡️ DRIVER SCOPING — driver sees ONLY their own returns
        // ═══════════════════════════════════════════════════════════
        if ($user->hasRole('Driver')) {
            $query->whereHas('sale', fn ($q) => $q->where('driver_id', $user->id));
        }
        // Admin/Shopkeeper filter by source (driver vs shop)
        elseif ($request->filled('source')) {
            if ($request->source === 'driver') {
                $query->whereHas('sale', fn ($q) => $q->whereNotNull('driver_id'));
            } elseif ($request->source === 'shop') {
                $query->whereHas('sale', fn ($q) => $q->whereNull('driver_id'));
            }
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('return_no', 'LIKE', "%{$search}%")
                  ->orWhereHas('sale', function ($s) use ($search) {
                      $s->where('invoice_no', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('customer', function ($c) use ($search) {
                      $c->where('name', 'LIKE', "%{$search}%");
                  });
            });
        }

        // Date Filter
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $returns = $query->latest()->paginate(15)->withQueryString();

        // ═══════════════════════════════════════════════════════════
        // AJAX REQUEST DETECTION (Live Search)
        // ═══════════════════════════════════════════════════════════
        if ($request->ajax() || $request->wantsJson() || $request->has('ajax')) {
            return response()
                ->view('sale-returns.partials.table', compact('returns'))
                ->header('Content-Type', 'text/html; charset=utf-8')
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
        }

        // Summary Stats — scoped per driver
        $statsQuery = SaleReturn::query();
        if ($user->hasRole('Driver')) {
            $statsQuery->whereHas('sale', fn ($q) => $q->where('driver_id', $user->id));
        }

        $totalReturnsAmount = (clone $statsQuery)->sum('total_return_amount');
        $totalReturnsCount  = (clone $statsQuery)->count();
        $todayReturnsAmount = (clone $statsQuery)->whereDate('created_at', today())->sum('total_return_amount');
        $todayReturnsCount  = (clone $statsQuery)->whereDate('created_at', today())->count();

        // Print Data
        $saleReturnForPrint = null;
        if ($request->filled('print_id')) {
            $saleReturnForPrint = SaleReturn::with('sale', 'customer', 'items.product', 'createdBy')
                ->find($request->print_id);

            if ($saleReturnForPrint) {
                $this->authorizeReturnAccess($saleReturnForPrint);
            }
        }

        return view('sale-returns.index', compact(
            'returns',
            'totalReturnsAmount',
            'totalReturnsCount',
            'todayReturnsAmount',
            'todayReturnsCount',
            'saleReturnForPrint'
        ));
    }

    // 2. Show form to create new return
    public function create(Request $request)
    {
        $user = auth()->user();
        $sale = null;
        $invoiceNo = $request->get('invoice_no');

        if ($invoiceNo) {
            $sale = Sale::with(['items.product', 'customer'])->where('invoice_no', $invoiceNo)->first();

            // 🛡️ Driver can only return their own sales
            if ($sale && $user->hasRole('Driver')) {
                if ((int) $sale->driver_id !== (int) $user->id) {
                    return back()->with('error', 'Aap sirf apni sales return kar sakte hain.');
                }
            }

            if (!$sale) {
                return back()->with('error', 'Invoice nahi mila. Dobara check karein.');
            }
        }

        // 🛡️ Also handle sale_id from driver sale-show page
        $saleId = $request->get('sale_id');
        if (!$sale && $saleId) {
            $sale = Sale::with(['items.product', 'customer'])->find($saleId);

            if ($sale && $user->hasRole('Driver')) {
                if ((int) $sale->driver_id !== (int) $user->id) {
                    abort(403, 'Aap sirf apni sales return kar sakte hain.');
                }
            }
        }

        $recentSales = Sale::with('customer')
            ->when($user->hasRole('Driver'), fn ($q) => $q->where('driver_id', $user->id))
            ->latest()
            ->take(12)
            ->get(['id', 'invoice_no', 'customer_id', 'total_amount', 'created_at']);

        return view('sale-returns.create', compact('sale', 'invoiceNo', 'recentSales'));
    }

    // 3. Store the return
    public function store(Request $request)
    {
        $request->validate([
            'sale_id' => 'required|exists:sales,id',
            'items' => 'required|array|min:1',
            'items.*.sale_item_id' => 'required|exists:sale_items,id',
            'items.*.quantity' => 'nullable|numeric|min:0',
            'refund_method' => 'required|in:cash,bank,udhaar',
            'notes' => 'nullable|string'
        ]);

        // 🛡️ Driver can only return their own sales
        $saleCheck = Sale::find($request->sale_id);
        if (auth()->user()->hasRole('Driver')) {
            if ((int) $saleCheck->driver_id !== (int) auth()->id()) {
                abort(403, 'Aap sirf apni sales return kar sakte hain.');
            }
        }

        DB::transaction(function () use ($request) {
            $sale = Sale::with('items')->findOrFail($request->sale_id);

            $returnNo = 'RTN-' . strtoupper(uniqid());
            $totalReturnAmount = 0;

            $saleReturn = SaleReturn::create([
                'return_no' => $returnNo,
                'sale_id' => $sale->id,
                'customer_id' => $sale->customer_id,
                'location_id' => $sale->location_id,
                'total_return_amount' => 0,
                'refund_method' => $request->refund_method,
                'notes' => $request->notes,
                'created_by' => auth()->id(),
            ]);

            foreach ($request->items as $itemData) {
                $qty = (float) ($itemData['quantity'] ?? 0);
                if ($qty <= 0) continue;

                $saleItem = $sale->items->find($itemData['sale_item_id']);
                if (!$saleItem) continue;

                $alreadyReturned = $sale->getReturnedQuantity($saleItem->id);
                $allowedToReturn = $saleItem->quantity - $alreadyReturned;

                if ($qty > $allowedToReturn) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items' => "Product {$saleItem->product->name} ki return quantity zyada hai. Sirf {$allowedToReturn} return ho sakti hai."
                    ]);
                }

                $lineTotal = $qty * $saleItem->unit_price;
                $totalReturnAmount += $lineTotal;

                SaleReturnItem::create([
                    'sale_return_id' => $saleReturn->id,
                    'sale_item_id' => $saleItem->id,
                    'product_id' => $saleItem->product_id,
                    'quantity' => $qty,
                    'unit_price' => $saleItem->unit_price,
                    'total' => $lineTotal,
                ]);

                $stock = Stock::firstOrCreate(
                    ['location_id' => $sale->location_id, 'product_id' => $saleItem->product_id],
                    ['quantity' => 0]
                );
                $stock->increment('quantity', $qty);

                StockMovement::create([
                    'to_location_id' => $sale->location_id,
                    'product_id' => $saleItem->product_id,
                    'quantity' => $qty,
                    'type' => 'return',
                    'reference_type' => SaleReturn::class,
                    'reference_id' => $saleReturn->id,
                    'created_by' => auth()->id(),
                    'notes' => 'Sale Return against ' . $sale->invoice_no,
                ]);
            }

            if ($totalReturnAmount <= 0) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'items' => 'Koi valid item select nahi kiya gaya.'
                ]);
            }

            $saleReturn->update(['total_return_amount' => $totalReturnAmount]);

            if ($sale->due_amount > 0) {
                $newDue = max(0, $sale->due_amount - $totalReturnAmount);
                $sale->update(['due_amount' => $newDue]);
            }
        });

        return redirect()->route('sale-returns.index')->with('success', 'Sale return successfully process ho gaya!');
    }

    // 4. Edit form
    public function edit(SaleReturn $saleReturn)
    {
        $this->authorizeReturnAccess($saleReturn);

        $saleReturn->load('items', 'sale.items.product', 'customer');

        $sale = $saleReturn->sale;

        // Har sale item ke liye max returnable = sold qty − doosri returns ki qty
        $returnedByOthers = [];
        foreach ($sale->items as $saleItem) {
            $returnedByOthers[$saleItem->id] = (float) SaleReturnItem::where('sale_item_id', $saleItem->id)
                ->where('sale_return_id', '!=', $saleReturn->id)
                ->sum('quantity');
        }

        $currentQty = $saleReturn->items->pluck('quantity', 'sale_item_id')->toArray();

        return view('sale-returns.edit', compact('saleReturn', 'sale', 'returnedByOthers', 'currentQty'));
    }

    // 5. Update return — purani effects reverse, nayi apply
    public function update(Request $request, SaleReturn $saleReturn)
    {
        $this->authorizeReturnAccess($saleReturn);

        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.sale_item_id' => 'required|exists:sale_items,id',
            'items.*.quantity' => 'nullable|numeric|min:0',
            'refund_method' => 'required|in:cash,bank,udhaar',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $saleReturn) {
            $sale = Sale::with('items')->lockForUpdate()->findOrFail($saleReturn->sale_id);
            $saleReturn->load('items');

            // Nayi quantities pehle validate karein (is return ko exclude karke)
            $newItems = [];
            $newTotal = 0;

            foreach ($request->items as $itemData) {
                $qty = (float) ($itemData['quantity'] ?? 0);
                if ($qty <= 0) continue;

                $saleItem = $sale->items->find($itemData['sale_item_id']);
                if (!$saleItem) continue;

                $returnedByOthers = (float) SaleReturnItem::where('sale_item_id', $saleItem->id)
                    ->where('sale_return_id', '!=', $saleReturn->id)
                    ->sum('quantity');
                $allowedToReturn = (float) $saleItem->quantity - $returnedByOthers;

                if ($qty > $allowedToReturn) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items' => "Product {$saleItem->product->name} ki return quantity zyada hai. Sirf {$allowedToReturn} return ho sakti hai."
                    ]);
                }

                $newItems[] = ['saleItem' => $saleItem, 'qty' => $qty];
                $newTotal += $qty * (float) $saleItem->unit_price;
            }

            if ($newTotal <= 0) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'items' => 'Koi valid item select nahi kiya gaya. Return khatam karna hai to Delete istemal karein.'
                ]);
            }

            // Purani return ka stock wapas nikalein (reverse)
            $this->reverseReturnStock($saleReturn, $sale);

            // Purani items hata kar nayi lagayein
            $saleReturn->items()->delete();

            foreach ($newItems as $entry) {
                $saleItem = $entry['saleItem'];
                $qty = $entry['qty'];
                $lineTotal = $qty * (float) $saleItem->unit_price;

                SaleReturnItem::create([
                    'sale_return_id' => $saleReturn->id,
                    'sale_item_id' => $saleItem->id,
                    'product_id' => $saleItem->product_id,
                    'quantity' => $qty,
                    'unit_price' => $saleItem->unit_price,
                    'total' => $lineTotal,
                ]);

                $stock = Stock::firstOrCreate(
                    ['location_id' => $sale->location_id, 'product_id' => $saleItem->product_id],
                    ['quantity' => 0]
                );
                $stock = Stock::where('id', $stock->id)->lockForUpdate()->first();
                $stock->increment('quantity', $qty);

                StockMovement::create([
                    'to_location_id' => $sale->location_id,
                    'product_id' => $saleItem->product_id,
                    'quantity' => $qty,
                    'type' => 'return',
                    'reference_type' => SaleReturn::class,
                    'reference_id' => $saleReturn->id,
                    'created_by' => auth()->id(),
                    'notes' => 'Sale Return (edited) against ' . $sale->invoice_no,
                ]);
            }

            $saleReturn->update([
                'total_return_amount' => $newTotal,
                'refund_method' => $request->refund_method,
                'notes' => $request->notes,
            ]);

            $this->recalculateSaleDue($sale);
        });

        return redirect()->route('sale-returns.show', $saleReturn)
            ->with('success', 'Sale return update ho gaya!');
    }

    // 6. Delete return — stock + baqaya mukammal reverse
    public function destroy(SaleReturn $saleReturn)
    {
        $this->authorizeReturnAccess($saleReturn);

        DB::transaction(function () use ($saleReturn) {
            $sale = Sale::lockForUpdate()->findOrFail($saleReturn->sale_id);
            $saleReturn->load('items');

            $this->reverseReturnStock($saleReturn, $sale);

            $saleReturn->items()->delete();
            $saleReturn->delete();

            $this->recalculateSaleDue($sale);
        });

        return redirect()->route('sale-returns.index')
            ->with('success', 'Sale return delete ho gaya — stock aur baqaya wapas pehle jaisa kar diya gaya hai.');
    }

    /**
     * Return ke zariye stock mein aya maal wapas nikalein.
     * Agar maal dobara bik chuka ho to stock negative nahi hoga —
     * jitna mojood hai utna hi niklega (movement mein asal qty likhi jayegi).
     */
    private function reverseReturnStock(SaleReturn $saleReturn, Sale $sale): void
    {
        foreach ($saleReturn->items as $item) {
            $qty = (float) $item->quantity;
            if ($qty <= 0) continue;

            $stock = Stock::where('location_id', $sale->location_id)
                ->where('product_id', $item->product_id)
                ->lockForUpdate()
                ->first();

            $removed = 0.0;
            if ($stock) {
                $removed = min((float) $stock->quantity, $qty);
                if ($removed > 0) {
                    $stock->decrement('quantity', $removed);
                }
            }

            if ($removed > 0) {
                StockMovement::create([
                    'from_location_id' => $sale->location_id,
                    'product_id' => $item->product_id,
                    'quantity' => $removed,
                    'type' => 'reversal',
                    'reference_type' => SaleReturn::class,
                    'reference_id' => $saleReturn->id,
                    'created_by' => auth()->id(),
                    'notes' => 'Sale Return reversal against ' . $sale->invoice_no,
                ]);
            }
        }
    }

    /**
     * Sale ki due dobara calculate karein: total − paid − tamam returns.
     * store() bhi due ko isi tarah kam karta hai, is liye ye formula
     * sequential flooring ke barabar result deta hai.
     */
    private function recalculateSaleDue(Sale $sale): void
    {
        $returnsTotal = (float) SaleReturn::where('sale_id', $sale->id)->sum('total_return_amount');

        $sale->update([
            'due_amount' => max(0, (float) $sale->total_amount - (float) $sale->paid_amount - $returnsTotal),
        ]);
    }

    // 7. Show return details
    public function show(SaleReturn $saleReturn)
    {
        $this->authorizeReturnAccess($saleReturn);
        $saleReturn->load('sale', 'customer', 'location', 'items.product', 'items.saleItem', 'createdBy');
        return view('sale-returns.show', compact('saleReturn'));
    }

    // 5. Print Return Receipt
    public function print(SaleReturn $saleReturn)
    {
        $this->authorizeReturnAccess($saleReturn);
        $saleReturn->load('sale', 'customer', 'location', 'items.product', 'createdBy');
        return view('sale-returns.print', compact('saleReturn'));
    }
}