<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseReturnController extends Controller
{
    public function index(Request $request)
    {
        $query = PurchaseReturn::with('purchase', 'supplier', 'location', 'createdBy', 'items');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('return_no', 'LIKE', "%{$s}%")
                  ->orWhereHas('purchase', fn ($pq) => $pq->where('purchase_no', 'LIKE', "%{$s}%")
                      ->orWhere('supplier_invoice_no', 'LIKE', "%{$s}%"))
                  ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'LIKE', "%{$s}%"))
                  ->orWhereHas('items', fn ($iq) => $iq->where('product_name', 'LIKE', "%{$s}%"));
            });
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }
        if ($request->filled('from_date')) {
            $query->whereDate('return_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('return_date', '<=', $request->to_date);
        }

        $returns = $query->latest()->paginate(100)->withQueryString();

        if ($request->ajax() || $request->wantsJson() || $request->has('ajax')) {
            return response()
                ->view('purchase-returns.partials.table', compact('returns'))
                ->header('Content-Type', 'text/html; charset=utf-8')
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
        }

        $totalReturnsAmount = (float) PurchaseReturn::sum('total_amount');
        $totalReturnsCount  = PurchaseReturn::count();
        $todayReturnsAmount = (float) PurchaseReturn::whereDate('return_date', today())->sum('total_amount');
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        return view('purchase-returns.index', compact(
            'returns', 'totalReturnsAmount', 'totalReturnsCount', 'todayReturnsAmount', 'suppliers'
        ));
    }

    public function create(Request $request)
    {
        $purchase = null;

        if ($request->filled('purchase_id')) {
            $purchase = Purchase::with(['items', 'supplier'])->find($request->purchase_id);
            if (!$purchase) {
                return back()->with('error', 'Purchase nahi mili. Dobara check karein.');
            }
        } elseif ($request->filled('purchase_no')) {
            $purchase = Purchase::with(['items', 'supplier'])
                ->where('purchase_no', $request->purchase_no)
                ->orWhere('supplier_invoice_no', $request->purchase_no)
                ->first();
            if (!$purchase) {
                return back()->with('error', 'Purchase nahi mili. Dobara check karein.');
            }
        }

        // Return hamesha Main Warehouse se — location select nahi hoti
        $mainLocation = Location::mainWarehouse();
        $locations = $mainLocation ? collect([$mainLocation]) : collect();
        $locationId = $mainLocation?->id;

        $itemRows = $purchase ? $this->itemRows($purchase, $locationId) : collect();

        $recentPurchases = Purchase::with('supplier')
            ->latest()
            ->take(12)
            ->get(['id', 'purchase_no', 'supplier_id', 'total_amount', 'due_amount', 'purchase_date', 'status']);

        return view('purchase-returns.create', compact(
            'purchase', 'locations', 'locationId', 'itemRows', 'recentPurchases'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'purchase_id' => 'required|exists:purchases,id',
            'location_id' => 'nullable|exists:locations,id',
            'return_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.purchase_item_id' => 'required|exists:purchase_items,id',
            'items.*.quantity' => 'nullable|numeric|min:0',
            'refund_method' => 'required|in:due_adjustment,cash,bank',
            'notes' => 'nullable|string',
        ]);

        $unmatched = [];

        $purchaseReturn = DB::transaction(function () use ($request, &$unmatched) {
            $purchase = Purchase::with('items')->lockForUpdate()->findOrFail($request->purchase_id);
            $location = $this->resolveLocation($request->location_id);

            $purchaseReturn = PurchaseReturn::create([
                'return_no' => 'PRTN-' . strtoupper(uniqid()),
                'purchase_id' => $purchase->id,
                'supplier_id' => $purchase->supplier_id,
                'location_id' => $location?->id,
                'return_date' => $request->return_date,
                'total_amount' => 0,
                'refund_method' => $request->refund_method,
                'status' => 'completed',
                'notes' => $request->notes,
                'created_by' => auth()->id(),
            ]);

            $total = $this->applyItems($purchase, $purchaseReturn, $request->items, $location, null, $unmatched);

            if ($total <= 0) {
                throw ValidationException::withMessages([
                    'items' => 'Koi valid item select nahi kiya gaya.',
                ]);
            }

            $purchaseReturn->update(['total_amount' => $total]);
            $purchase->recalculate();

            return $purchaseReturn;
        });

        $message = 'Purchase return successfully process ho gaya! Supplier ka due kam kar diya gaya hai.';
        if (!empty($unmatched)) {
            $message .= ' Note: ' . implode(', ', $unmatched) . ' ka product catalog mein match nahi mila, is liye un ka stock adjust nahi hua.';
        }

        return redirect()->route('purchase-returns.show', $purchaseReturn)->with('success', $message);
    }

    public function show(PurchaseReturn $purchaseReturn)
    {
        $purchaseReturn->load('purchase', 'supplier', 'location', 'items.product', 'items.purchaseItem', 'createdBy');

        return view('purchase-returns.show', compact('purchaseReturn'));
    }

    public function edit(PurchaseReturn $purchaseReturn)
    {
        $purchaseReturn->load('items', 'purchase.items', 'supplier');
        $purchase = $purchaseReturn->purchase;

        $mainLocation = Location::mainWarehouse();
        $locations = $mainLocation ? collect([$mainLocation]) : collect();
        $locationId = $mainLocation?->id;

        // Har purchase item ke liye max returnable = purchased − doosri returns ki qty
        $returnedByOthers = [];
        foreach ($purchase->items as $purchaseItem) {
            $returnedByOthers[$purchaseItem->id] = PurchaseReturn::returnedQuantityForItem($purchaseItem->id, $purchaseReturn->id);
        }

        $currentQty = $purchaseReturn->items->pluck('quantity', 'purchase_item_id')->toArray();

        return view('purchase-returns.edit', compact(
            'purchaseReturn', 'purchase', 'locations', 'locationId', 'returnedByOthers', 'currentQty'
        ));
    }

    public function update(Request $request, PurchaseReturn $purchaseReturn)
    {
        $request->validate([
            'location_id' => 'nullable|exists:locations,id',
            'return_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.purchase_item_id' => 'required|exists:purchase_items,id',
            'items.*.quantity' => 'nullable|numeric|min:0',
            'refund_method' => 'required|in:due_adjustment,cash,bank',
            'notes' => 'nullable|string',
        ]);

        $unmatched = [];

        DB::transaction(function () use ($request, $purchaseReturn, &$unmatched) {
            $purchase = Purchase::with('items')->lockForUpdate()->findOrFail($purchaseReturn->purchase_id);
            $purchaseReturn->load('items');
            $location = $this->resolveLocation($request->location_id);

            // Pehle nayi quantities validate karein (stock check reversal ke baad hoga,
            // is liye pehle reverse, phir apply — koi error aaye to poori transaction rollback)
            $this->reverseReturnStock($purchaseReturn);
            $purchaseReturn->items()->delete();

            $total = $this->applyItems($purchase, $purchaseReturn, $request->items, $location, $purchaseReturn->id, $unmatched);

            if ($total <= 0) {
                throw ValidationException::withMessages([
                    'items' => 'Koi valid item select nahi kiya gaya. Return khatam karna hai to Delete istemal karein.',
                ]);
            }

            $purchaseReturn->update([
                'location_id' => $location?->id,
                'return_date' => $request->return_date,
                'total_amount' => $total,
                'refund_method' => $request->refund_method,
                'notes' => $request->notes,
            ]);

            $purchase->recalculate();
        });

        $message = 'Purchase return update ho gaya! Stock aur supplier due dobara calculate kar diya gaya hai.';
        if (!empty($unmatched)) {
            $message .= ' Note: ' . implode(', ', $unmatched) . ' ka product catalog mein match nahi mila, is liye un ka stock adjust nahi hua.';
        }

        return redirect()->route('purchase-returns.show', $purchaseReturn)->with('success', $message);
    }

    public function destroy(PurchaseReturn $purchaseReturn)
    {
        DB::transaction(function () use ($purchaseReturn) {
            $purchase = Purchase::lockForUpdate()->findOrFail($purchaseReturn->purchase_id);
            $purchaseReturn->load('items');

            $this->reverseReturnStock($purchaseReturn);
            $purchaseReturn->items()->delete();
            $purchaseReturn->delete();

            $purchase->recalculate();
        });

        return redirect()->route('purchase-returns.index')
            ->with('success', 'Purchase return delete ho gaya — stock aur supplier due wapas pehle jaisa kar diya gaya hai.');
    }

    /**
     * Return items validate karke save karein aur stock kam karein.
     * Product naam se match ho to stock lazmi kam hota hai (guard ke sath);
     * match na ho to sirf due adjust hota hai aur naam $unmatched mein jata hai.
     */
    private function applyItems(Purchase $purchase, PurchaseReturn $purchaseReturn, array $itemsInput, ?Location $location, ?int $excludeReturnId, array &$unmatched): float
    {
        $total = 0;

        foreach ($itemsInput as $itemData) {
            $qty = (float) ($itemData['quantity'] ?? 0);
            if ($qty <= 0) continue;

            $purchaseItem = $purchase->items->find($itemData['purchase_item_id']);
            if (!$purchaseItem) continue;

            $alreadyReturned = PurchaseReturn::returnedQuantityForItem($purchaseItem->id, $excludeReturnId);
            $allowedToReturn = (float) $purchaseItem->quantity - $alreadyReturned;

            if ($qty > $allowedToReturn) {
                throw ValidationException::withMessages([
                    'items' => "Product {$purchaseItem->product_name} ki return quantity zyada hai. Sirf {$allowedToReturn} return ho sakti hai.",
                ]);
            }

            $product = $purchaseItem->product_id ? Product::find($purchaseItem->product_id) : Product::findByPurchaseName($purchaseItem->product_name);
            $lineTotal = $qty * (float) $purchaseItem->unit_price;
            $total += $lineTotal;

            PurchaseReturnItem::create([
                'purchase_return_id' => $purchaseReturn->id,
                'purchase_item_id' => $purchaseItem->id,
                'product_id' => $product?->id,
                'product_name' => $purchaseItem->product_name,
                'quantity' => $qty,
                'unit_price' => $purchaseItem->unit_price,
                'total' => $lineTotal,
            ]);

            if (!$product) {
                $unmatched[] = $purchaseItem->product_name;
                continue;
            }

            if (!$location) {
                throw ValidationException::withMessages([
                    'location_id' => 'Stock kam karne ke liye location select karein.',
                ]);
            }

            $stock = Stock::where('location_id', $location->id)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            $available = $stock
                ? (float) $stock->quantity - (float) ($stock->reserved_quantity ?? 0)
                : 0.0;

            $baseQty = $product->toBaseQuantity($qty, $purchaseItem->unit);
            if ($baseQty > $available) {
                throw ValidationException::withMessages([
                    'items' => "Product {$product->name} ka stock {$location->name} par sirf {$available} hai — {$qty} return nahi ho sakta. Maal bik/assign ho chuka hai, pehle stock check karein.",
                ]);
            }

            $stock->decrement('quantity', $baseQty);

            StockMovement::create([
                'from_location_id' => $location->id,
                'product_id' => $product->id,
                'quantity' => $baseQty,
                'type' => 'purchase_return',
                'reference_type' => PurchaseReturn::class,
                'reference_id' => $purchaseReturn->id,
                'created_by' => auth()->id(),
                'notes' => 'Purchase Return against ' . $purchase->purchase_no,
            ]);
        }

        return $total;
    }

    /** Return ke zariye kam hua stock wapas barhayein (edit/delete par). */
    private function reverseReturnStock(PurchaseReturn $purchaseReturn): void
    {
        foreach ($purchaseReturn->items as $item) {
            $product = $item->product_id ? Product::find($item->product_id) : null;
            $qty = $product ? $product->toBaseQuantity((float) $item->quantity, $item->purchaseItem?->unit) : (float) $item->quantity;
            if ($qty <= 0 || !$item->product_id || !$purchaseReturn->location_id) continue;

            $stock = Stock::firstOrCreate(
                ['location_id' => $purchaseReturn->location_id, 'product_id' => $item->product_id],
                ['quantity' => 0]
            );
            $stock = Stock::where('id', $stock->id)->lockForUpdate()->first();
            $stock->increment('quantity', $qty);

            StockMovement::create([
                'to_location_id' => $purchaseReturn->location_id,
                'product_id' => $item->product_id,
                'quantity' => $qty,
                'type' => 'purchase_return_reversal',
                'reference_type' => PurchaseReturn::class,
                'reference_id' => $purchaseReturn->id,
                'created_by' => auth()->id(),
                'notes' => 'Purchase Return reversal ' . $purchaseReturn->return_no,
            ]);
        }
    }

    private function resolveLocation(?int $locationId): ?Location
    {
        // Doosri location bhejne par bhi return Main Warehouse se hoga
        return Location::mainWarehouse();
    }


    /** Create form ke liye har purchase item ki row: purchased/returned/max/stock. */
    private function itemRows(Purchase $purchase, ?int $locationId)
    {
        return $purchase->items->map(function ($item) use ($purchase, $locationId) {
            $returned = $purchase->getReturnedQuantity($item->id);
            $product = $item->product_id ? Product::find($item->product_id) : Product::findByPurchaseName($item->product_name);
            $stockAvailable = null;

            if ($product && $locationId) {
                $stock = Stock::where('location_id', $locationId)
                    ->where('product_id', $product->id)
                    ->first();
                $stockAvailable = $stock
                    ? (float) $stock->quantity - (float) ($stock->reserved_quantity ?? 0)
                    : 0.0;
            }

            return [
                'item' => $item,
                'returned' => $returned,
                'maxReturnable' => (float) $item->quantity - $returned,
                'product' => $product,
                'stockAvailable' => $stockAvailable,
            ];
        });
    }
}
