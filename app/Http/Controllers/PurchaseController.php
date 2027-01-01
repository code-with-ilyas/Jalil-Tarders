<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Http\Request;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $query = Purchase::with('supplier');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('purchase_no', 'LIKE', "%{$s}%")
                  ->orWhere('supplier_invoice_no', 'LIKE', "%{$s}%")
                  ->orWhere('items_summary', 'LIKE', "%{$s}%")
                  ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'LIKE', "%{$s}%"))
                  ->orWhereHas('items', fn ($iq) => $iq->where('product_name', 'LIKE', "%{$s}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $purchases = $query->latest()->paginate(100)->withQueryString();

        if ($request->ajax() || $request->wantsJson() || $request->has('ajax')) {
            return response()
                ->view('purchases.partials.table', compact('purchases'))
                ->header('Content-Type', 'text/html; charset=utf-8')
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
        }

        $totalPurchased = Purchase::sum('total_amount');
        $totalPaid      = Purchase::sum('paid_amount');
        $totalDue       = Purchase::sum('due_amount');

        return view('purchases.index', compact('purchases', 'totalPurchased', 'totalPaid', 'totalDue'));
    }

    public function create(Request $request)
    {
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $selectedSupplierId = $request->get('supplier_id');
        // Product one-time entry hai — purchase mein dropdown se select hoga,
        // save par stock Main Warehouse mein automatic plus ho jayega.
        $products = Product::where('is_active', true)->orderBy('name')
            ->get(['id', 'name', 'sku', 'unit', 'wholesale_unit', 'unit_size', 'cost_price']);

        $mainLocation = Location::mainWarehouse();
        return view('purchases.create', compact('suppliers', 'selectedSupplierId', 'products', 'mainLocation'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'supplier_id'         => 'required|exists:suppliers,id',
            'supplier_invoice_no' => 'nullable|string|max:100',
            'purchase_date'       => 'required|date',
            'notes'               => 'nullable|string',
            'items'               => 'required|array|min:1',
            'items.*.product_id'   => 'nullable|exists:products,id',
            'items.*.product_name' => 'nullable|string|max:255',
            'items.*.quantity'     => 'required|numeric|min:0.01',
            'items.*.unit'         => 'nullable|string|max:30',
            'items.*.unit_price'   => 'required|numeric|min:0',
        ]);

        foreach ($request->items as $item) {
            if (empty($item['product_id']) && trim((string) ($item['product_name'] ?? '')) === '') {
                return back()->withInput()->with('error', 'Har item mein product dropdown se select karein.');
            }
        }

        $this->validateItemUnits($request->items);

        $service = app(\App\Services\PurchaseService::class);
        $service->createPurchase([
            'supplier_id'         => $request->supplier_id,
            'supplier_invoice_no' => $request->supplier_invoice_no,
            'purchase_date'       => $request->purchase_date,
            'notes'               => $request->notes,
            'items'               => $this->mergeDuplicateItems($request->items),
        ], auth()->user());

        $message = 'Purchase record ho gaya! Stock Main Warehouse mein automatic plus ho gaya hai. Ab payments add karein.';
        if (!empty($service->unmatchedNames())) {
            $message .= ' Note: ' . implode(', ', $service->unmatchedNames())
                . ' ka product match nahi mila, un ka stock plus nahi hua — product pehle add karke dropdown se select karein.';
        }

        return redirect()->route('purchases.index')->with('success', $message);
    }

    public function show(Purchase $purchase)
    {
        $purchase->load(['supplier', 'items', 'payments.createdBy', 'createdBy', 'returns.items', 'returns.createdBy']);

        return view('purchases.show', compact('purchase'));
    }

    public function edit(Purchase $purchase)
    {
        if ($purchase->status === 'paid' || (float) $purchase->due_amount <= 0) {
            return back()->with('error', 'Paid bill edit nahi ho sakta — hisaab mukammal hai.');
        }

        if ($purchase->returns()->count() > 0) {
            return back()->with('error', 'Purchase edit nahi ho sakta — is par purchase returns ho chuke hain. Pehle returns delete karein.');
        }

        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $products = Product::where('is_active', true)->orderBy('name')
            ->get(['id', 'name', 'sku', 'unit', 'wholesale_unit', 'unit_size', 'cost_price']);

        $purchase->load('items');

        $mainLocation = Location::mainWarehouse();
        return view('purchases.edit', compact('purchase', 'suppliers', 'products', 'mainLocation'));
    }

    public function update(Request $request, Purchase $purchase)
    {
        if ($purchase->status === 'paid' || (float) $purchase->due_amount <= 0) {
            return back()->with('error', 'Paid bill edit nahi ho sakta — hisaab mukammal hai.');
        }

        if ($purchase->returns()->count() > 0) {
            return back()->with('error', 'Purchase edit nahi ho sakta — is par purchase returns ho chuke hain. Pehle returns delete karein.');
        }

        $request->validate([
            'supplier_id'         => 'required|exists:suppliers,id',
            'supplier_invoice_no' => 'nullable|string|max:100',
            'purchase_date'       => 'required|date',
            'notes'               => 'nullable|string',
            'items'               => 'required|array|min:1',
            'items.*.product_id'   => 'nullable|exists:products,id',
            'items.*.product_name' => 'nullable|string|max:255',
            'items.*.quantity'     => 'required|numeric|min:0.01',
            'items.*.unit'         => 'nullable|string|max:30',
            'items.*.unit_price'   => 'required|numeric|min:0',
        ]);

        foreach ($request->items as $item) {
            if (empty($item['product_id']) && trim((string) ($item['product_name'] ?? '')) === '') {
                return back()->withInput()->with('error', 'Har item mein product dropdown se select karein.');
            }
        }

        $this->validateItemUnits($request->items);

        $newTotal = collect($request->items)->sum(fn ($i) => (float) $i['quantity'] * (float) $i['unit_price']);
        $alreadyPaid = (float) $purchase->payments()->sum('amount');
        if (round($newTotal, 2) < round($alreadyPaid, 2)) {
            return back()->withInput()->with('error', 'Purchase total paid amount (Rs. ' . number_format($alreadyPaid, 0) . ') se kam nahi ho sakta — pehle payment adjust/delete karein.');
        }

        $service = app(\App\Services\PurchaseService::class);
        $service->updatePurchase($purchase, [
            'supplier_id'         => $request->supplier_id,
            'supplier_invoice_no' => $request->supplier_invoice_no,
            'purchase_date'       => $request->purchase_date,
            'notes'               => $request->notes,
            'items'               => $this->mergeDuplicateItems($request->items),
        ], auth()->user());

        $message = 'Purchase update ho gaya! Stock Main Warehouse mein dobara hisaab ho gaya hai.';
        if (!empty($service->unmatchedNames())) {
            $message .= ' Note: ' . implode(', ', $service->unmatchedNames())
                . ' ka product match nahi mila, un ka stock adjust nahi hua.';
        }

        return redirect()->route('purchases.index')->with('success', $message);
    }

    /** Same product + unit + price dobara aye to nayi row nahi, quantity merge hogi. Unit clean label mein jayegi. */
    private function mergeDuplicateItems(array $items): array
    {
        $merged = [];
        foreach ($items as $item) {
            $item['unit'] = Product::cleanUnitLabel($item['unit'] ?? '') ?: 'Cotton';
            $key = ($item['product_id'] ?? mb_strtolower(trim((string) ($item['product_name'] ?? ''))))
                . '|' . $item['unit'] . '|' . (float) ($item['unit_price'] ?? 0);
            if (isset($merged[$key])) {
                $merged[$key]['quantity'] = round((float) $merged[$key]['quantity'] + (float) $item['quantity'], 2);
            } else {
                $merged[$key] = $item;
            }
        }
        return array_values($merged);
    }

    /**
     * Server par unit lazmi product ke wholesale/retail unit se match kare —
     * galat unit aye to purchase rukegi, chup chaap galat stock nahi banega.
     * Pieces wali base unit mein decimal quantity nahi chalegi.
     */
    private function validateItemUnits(array $items): void
    {
        foreach ($items as $item) {
            $product = !empty($item['product_id'])
                ? Product::find((int) $item['product_id'])
                : (!empty($item['product_name']) ? Product::findByPurchaseName($item['product_name']) : null);
            if (!$product) {
                continue;
            }
            // Sirf Cotton / Liters / Pieces — purana kg/cotton_bag Cotton mein map hoga, error nahi ayega
            $unit = Product::cleanUnitLabel($item['unit'] ?? '');
            $allowed = array_values(array_unique(array_filter([
                $product->displayUnit(),
                $product->hasConversion() ? $product->displayWholesaleUnit() : null,
            ])));
            if ($unit !== '' && !in_array($unit, $allowed, true)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'items' => 'Product ' . $product->name . ' ki unit galat hai — sirf '
                        . implode(' ya ', $allowed) . ' select karein, taake stock sahi convert ho.',
                ]);
            }
            if ($product->baseIsPieces()) {
                $baseQty = $product->toBaseQuantity((float) $item['quantity'], $unit !== '' ? $unit : $product->displayWholesaleUnit());
                if (abs($baseQty - round($baseQty)) > 0.001) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items' => 'Product ' . $product->name . ' pieces mein hai — decimal pieces nahi chalenge, poori quantity likhein.',
                    ]);
                }
            }
        }
    }

    public function destroy(Purchase $purchase)
    {
        if ($purchase->payments()->count() > 0) {
            return back()->with('error', 'Purchase delete nahi ho sakta — payments ho chuki hain.');
        }

        if ($purchase->returns()->count() > 0) {
            return back()->with('error', 'Purchase delete nahi ho sakta — is par purchase returns ho chuke hain. Pehle returns delete karein.');
        }

        app(\App\Services\PurchaseService::class)->deletePurchase($purchase, auth()->user());

        return redirect()->route('purchases.index')
            ->with('success', 'Purchase delete ho gaya! Stock Main Warehouse se wapas kam kar diya gaya hai.');
    }

}