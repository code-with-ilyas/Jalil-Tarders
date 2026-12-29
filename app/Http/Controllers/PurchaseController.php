<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        return view('purchases.create', compact('suppliers', 'selectedSupplierId'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'supplier_id'         => 'required|exists:suppliers,id',
            'supplier_invoice_no' => 'nullable|string|max:100',
            'purchase_date'       => 'required|date',
            'notes'               => 'nullable|string',
            'items'               => 'required|array|min:1',
            'items.*.product_name' => 'required|string|max:255',
            'items.*.quantity'     => 'required|numeric|min:0.01',
            'items.*.unit'         => 'nullable|string|max:30',
            'items.*.unit_price'   => 'required|numeric|min:0',
        ]);

        app(\App\Services\PurchaseService::class)->createPurchase([
            'supplier_id'         => $request->supplier_id,
            'supplier_invoice_no' => $request->supplier_invoice_no,
            'purchase_date'       => $request->purchase_date,
            'notes'               => $request->notes,
            'items'               => $request->items,
        ], auth()->user());

        return redirect()->route('purchases.index')
            ->with('success', 'Purchase record ho gaya! Ab payments add karein.');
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
        
        // Items load karna lazmi hai
        $purchase->load('items');

        // Ye line '$purchase' variable ko view mein pass karti hai
        return view('purchases.edit', compact('purchase', 'suppliers'));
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
            'items.*.product_name' => 'required|string|max:255',
            'items.*.quantity'     => 'required|numeric|min:0.01',
            'items.*.unit'         => 'nullable|string|max:30',
            'items.*.unit_price'   => 'required|numeric|min:0',
        ]);

        $newTotal = collect($request->items)->sum(fn ($i) => (float) $i['quantity'] * (float) $i['unit_price']);
        $alreadyPaid = (float) $purchase->payments()->sum('amount');
        if (round($newTotal, 2) < round($alreadyPaid, 2)) {
            return back()->withInput()->with('error', 'Purchase total paid amount (Rs. ' . number_format($alreadyPaid, 0) . ') se kam nahi ho sakta — pehle payment adjust/delete karein.');
        }

        DB::transaction(function () use ($request, $purchase) {
            $total = 0;
            foreach ($request->items as $item) {
                $total += $item['quantity'] * $item['unit_price'];
            }
            $total = round($total, 2);

            $summary = collect($request->items)
                ->map(fn ($i) => $i['quantity'] . ($i['unit'] ?? '') . ' ' . $i['product_name'])
                ->implode(', ');

            $purchase->update([
                'supplier_id'         => $request->supplier_id,
                'supplier_invoice_no' => $request->supplier_invoice_no,
                'purchase_date'       => $request->purchase_date,
                'items_summary'       => $summary,
                'total_amount'        => $total,
                'notes'               => $request->notes,
            ]);

            // Payments waisi ki waisi rehti hain; supplier badla ho to
            // payments bhi naye supplier par shift hon taake ledger sahi rahe.
            $purchase->payments()->update(['supplier_id' => $request->supplier_id]);

            $purchase->items()->delete();

            foreach ($request->items as $item) {
                PurchaseItem::create([
                    'purchase_id'  => $purchase->id,
                    'product_name' => $item['product_name'],
                    'quantity'     => $item['quantity'],
                    'unit'         => $item['unit'] ?? null,
                    'unit_price'   => $item['unit_price'],
                    'total'        => $item['quantity'] * $item['unit_price'],
                ]);
            }

            app(\App\Services\PurchaseService::class)->syncProductCostPrices($request->items);

            // Paid/due/status payments se dobara hisaab — edit ke baad
            // supplier due hamesha sahi rahe, duplicate entry nahi banti.
            $purchase->recalculate();
        });

        return redirect()->route('purchases.index')->with('success', 'Purchase update ho gaya!');
    }

    public function destroy(Purchase $purchase)
    {
        if ($purchase->payments()->count() > 0) {
            return back()->with('error', 'Purchase delete nahi ho sakta — payments ho chuki hain.');
        }

        if ($purchase->returns()->count() > 0) {
            return back()->with('error', 'Purchase delete nahi ho sakta — is par purchase returns ho chuke hain. Pehle returns delete karein.');
        }

        $purchase->delete();

        return redirect()->route('purchases.index')->with('success', 'Purchase delete ho gaya!');
    }

}