<?php

namespace App\Http\Controllers;

use App\Mail\SaleInvoiceMail;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $baseQuery = Sale::with(['customer', 'location', 'items.product']);

        $filter = $request->get('filter', 'both');

        if ($request->filled('search')) {
            $search = $request->search;
            $baseQuery->where(function ($q) use ($search) {
                $q->where('invoice_no', 'LIKE', "%{$search}%")
                  ->orWhereHas('customer', function ($c) use ($search) {
                      $c->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('phone', 'LIKE', "%{$search}%");
                  });
            });
        }

        if ($request->filled('customer_id')) {
            $baseQuery->where('customer_id', $request->customer_id);
        }

        if ($request->filled('from_date')) {
            $baseQuery->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $baseQuery->whereDate('created_at', '<=', $request->to_date);
        }

        $dueSales = (clone $baseQuery)
            ->where('due_amount', '>', 0)
            ->latest()
            ->paginate(100, ['*'], 'due_page')
            ->withQueryString();

        $clearedSales = (clone $baseQuery)
            ->where('due_amount', '<=', 0)
            ->latest()
            ->paginate(100, ['*'], 'cleared_page')
            ->withQueryString();

        // Keep $sales alias for backward compatibility
        $sales = $filter === 'paid' ? $clearedSales : $dueSales;

        // Summary stats
        $totalSales = Sale::sum('total_amount');
        $totalPaid  = Sale::sum('paid_amount');
        $totalDue   = Sale::sum('due_amount');
        $totalCount = Sale::count();

        $totalReturns = SaleReturn::sum('total_return_amount');
        $returnCount  = SaleReturn::count();
        $netSales = $totalSales - $totalReturns;

        $todaySalesGross = Sale::whereDate('created_at', today())->sum('total_amount');
        $todayReturns    = SaleReturn::whereDate('created_at', today())->sum('total_return_amount');
        $todayNetSales   = $todaySalesGross - $todayReturns;
        $todayCount = Sale::whereDate('created_at', today())->count();

        $unpaidCount = Sale::where('due_amount', '>', 0)->count();
        $unpaidTotal = Sale::where('due_amount', '>', 0)->sum('due_amount');

        $customers = Customer::where('is_active', true)->orderBy('name')->get();

        return view('sales.index', compact(
            'sales', 'dueSales', 'clearedSales', 'filter',
            'totalSales', 'totalPaid', 'totalDue', 'totalCount',
            'totalReturns', 'returnCount', 'netSales',
            'todaySalesGross', 'todayReturns', 'todayNetSales',
            'todayCount', 'unpaidCount', 'unpaidTotal', 'customers'
        ));
    }

    public function create()
    {
        $customers = Customer::where('is_active', true)
            ->withSum('sales', 'due_amount')
            ->orderBy('name')
            ->get();
        // Sirf Main Warehouse — POS location default/fix, change nahi hogi
        $mainLocation = Location::mainWarehouse();
        $locations = $mainLocation ? collect([$mainLocation]) : collect();
        $products  = Product::where('is_active', true)->with('prices', 'stocks')->get();

        $productsData = $products->map(function ($p) {
            return [
                'id'              => $p->id,
                'name'            => $p->name,
                'sku'             => $p->sku,
                'retail_price'    => (float) $p->retailPrice(),
                'wholesale_price' => (float) $p->wholesalePrice(),
                'unit'            => $p->displayUnit(),
                'wholesale_unit'  => $p->displayWholesaleUnit(),
                'unit_size'       => $p->unitFactor(),
                'stock_by_location' => $p->stocks->pluck('quantity', 'location_id')->toArray(),
            ];
        });

        $maxInvoice = 0;
        foreach (Sale::withoutGlobalScopes()->where('invoice_no', 'LIKE', 'INV-%')->pluck('invoice_no') as $existingInvoice) {
            if (preg_match('/^INV-(\d+)$/', (string) $existingInvoice, $m)) {
                $maxInvoice = max($maxInvoice, (int) $m[1]);
            }
        }
        $nextInvoicePreview = 'INV-' . str_pad((string) ($maxInvoice + 1), 2, '0', STR_PAD_LEFT);

        return view('sales.create', compact('customers', 'locations', 'mainLocation', 'products', 'productsData', 'nextInvoicePreview'));
    }

    public function getStock(Request $request)
    {
        // Sirf Main Warehouse ka stock — koi aur location nahi
        $mainLocation = Location::mainWarehouse();
        $stocks = $mainLocation
            ? Stock::where('location_id', $mainLocation->id)->get()
            : collect();

        $stockData = [];
        foreach ($stocks as $stock) {
            $stockData[$stock->product_id] = (float) $stock->quantity;
        }

        return response()->json([
            'success' => true,
            'stocks'  => $stockData,
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // STORE — Save Sale + Auto Email
    // ═══════════════════════════════════════════════════════════════
    public function store(Request $request)
    {
        $sale = $this->processSale($request);

        // ⭐ AUTOMATIC EMAIL SEND
        $emailSent = $this->sendInvoiceEmail($sale);

        $message = $emailSent
            ? 'Sale saved & invoice email bhej di gayi hai!'
            : 'Sale saved successfully!';

        $redirectRoute = $request->input('redirect_after') === 'index'
            ? 'sales.index'
            : 'sales.create';

        return redirect()->route($redirectRoute)
            ->with('success', $message)
            ->with('email_status', $emailSent ? 'sent' : 'skipped')
            ->with('last_sale_id', $sale->id);
    }

    // ═══════════════════════════════════════════════════════════════
    // STORE & PRINT — Save + Email + Print Page
    // ═══════════════════════════════════════════════════════════════
    public function storeAndPrint(Request $request)
    {
        $sale = $this->processSale($request);

        // ⭐ AUTOMATIC EMAIL SEND
        $emailSent = $this->sendInvoiceEmail($sale);

        if ($request->expectsJson()) {
            $sale->load(['items.product', 'customer', 'location']);
            $brand = \App\Models\SiteSetting::brandContext($sale->tenant_id ?? null);

            return response()->json([
                'success'    => true,
                'message'    => $emailSent ? 'Sale saved & invoice email sent!' : 'Sale saved successfully!',
                'sale_id'    => $sale->id,
                'print_url'  => route('sales.print', $sale->id),
                'receipt'    => [
                    'kind'         => 'sale',
                    'brand_name'   => $brand['upper_name'],
                    'tagline'      => $brand['tagline'],
                    'brand_phone'  => $brand['phone'] ?: '',
                    'powered_by'   => $brand['full_name'],
                    'invoice_no'   => $sale->invoice_no,
                    'date'         => $sale->created_at->format('d/m/Y h:i A'),
                    'location'     => $sale->location?->name ?? '',
                    'customer'     => $sale->customer?->name ?? 'Walk-in',
                    'phone'        => $sale->customer_phone ?: ($sale->customer?->phone ?? ''),
                    'payment_type' => $sale->payment_type,
                    'discount'     => (float) ($sale->discount ?? 0),
                    'total'        => (float) $sale->total_amount,
                    'paid'         => (float) $sale->paid_amount,
                    'due'          => (float) $sale->due_amount,
                    'items'        => $sale->items->map(fn ($i) => [
                        'name'       => $i->product->name ?? 'Product',
                        'qty'        => (float) $i->quantity,
                        'unit'       => $i->unit,
                        'unit_price' => (float) $i->unit_price,
                        'total'      => (float) $i->total,
                    ])->values(),
                ],
            ]);
        }

        return redirect()->route('sales.print', $sale->id);
    }

    public function storeAndPrintA4(Request $request)
{
    $sale = $this->processSale($request);

    $this->sendInvoiceEmail($sale);

    return redirect()->route('sales.invoicePrint', $sale->id);
}

    // ═══════════════════════════════════════════════════════════════
    // ⭐ EMAIL SEND HELPER — Reusable
    // ═══════════════════════════════════════════════════════════════
    private function sendInvoiceEmail(Sale $sale): bool
    {
        // Email resolve: sale snapshot > customer live
        $email = $sale->customer_email ?? $sale->customer->email ?? null;

        if (empty($email)) {
            Log::info("Sale #{$sale->invoice_no}: No email — skipping");
            return false;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Log::warning("Sale #{$sale->invoice_no}: Invalid email — {$email}");
            return false;
        }

        try {
            Mail::to($email)->send(new SaleInvoiceMail($sale));
            $sale->update(['email_sent_at' => now()]);
            Log::info("Sale #{$sale->invoice_no}: Email sent to {$email}");
            return true;
        } catch (\Exception $e) {
            Log::error("Sale #{$sale->invoice_no}: Email failed — " . $e->getMessage());
            return false;
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // PROCESS SALE — Core logic SaleService mein hai (online POS aur
    // Main Offline sync dono wahi istemal karte hain)
    // ═══════════════════════════════════════════════════════════════
    private function processSale(Request $request)
    {
        $request->validate([
            'customer_id'        => 'nullable|exists:customers,id',
            'customer_phone'     => 'nullable|string|max:30',
            'customer_email'     => 'nullable|email|max:255',
            'location_id'        => 'nullable|exists:locations,id',
            'type'               => 'required|in:retail,wholesale',
            'paid_amount'        => 'nullable|numeric|min:0',
            'discount'           => 'nullable|numeric|min:0',
            'notes'              => 'nullable|string|max:500',
            'items'              => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity'   => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        // Sirf Main Warehouse — POS sale yahin se hogi, location change nahi hogi
        $mainLocation = Location::mainWarehouse();
        if (!$mainLocation) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'location_id' => 'Main Warehouse nahi mila — pehle Main Warehouse add karein.',
            ]);
        }

        $result = app(\App\Services\SaleService::class)->createSale([
            'customer_id'    => $request->customer_id,
            'customer_phone' => $request->customer_phone,
            'customer_email' => $request->customer_email,
            'location_id'    => $mainLocation->id,
            'type'           => $request->type,
            'paid_amount'    => (float) ($request->paid_amount ?? 0),
            'discount'       => (float) ($request->discount ?? 0),
            'notes'          => $request->notes,
            'items'          => $request->items,
        ], auth()->user());

        return $result['sale'];
    }

    public function show(Sale $sale)
    {
        $sale->load('items.product', 'customer', 'location', 'returns.items.product');
        return view('sales.show', compact('sale'));
    }

    public function destroy(Sale $sale)
    {
        DB::transaction(function () use ($sale) {
            if ($sale->returns()->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'error' => 'Yeh sale delete nahi ho sakti kyunke is par return ho chuka hai.'
                ]);
            }

            foreach ($sale->items as $item) {
                $stock = Stock::where('location_id', $sale->location_id)
                    ->where('product_id', $item->product_id)
                    ->first();

                if ($stock) {
                    $product = \App\Models\Product::find($item->product_id);
                    $stock->increment('quantity', $product ? $product->toBaseQuantity((float) $item->quantity, $sale->type ?? 'retail') : (float) $item->quantity);
                }

                StockMovement::where('reference_type', Sale::class)
                    ->where('reference_id', $sale->id)
                    ->delete();
            }

            $sale->delete();
        });

        return back()->with('success', 'Sale deleted successfully and stock restored!');
    }

    public function print(Sale $sale)
    {
        $sale->load('items.product', 'customer', 'location');
        return view('sales.print', compact('sale'));
    }

    public function printInvoice(Sale $sale)
    {
        $sale->load('items.product', 'customer', 'location');
        return view('sales.invoice_print', compact('sale'));
    }

    // ═══════════════════════════════════════════════════════════════
    // MANUAL RE-SEND EMAIL (Optional — for failed emails)
    // ═══════════════════════════════════════════════════════════════
    public function resendEmail(Sale $sale)
    {
        $sent = $this->sendInvoiceEmail($sale);

        return back()->with(
            $sent ? 'success' : 'error',
            $sent
                ? 'Invoice email dobara bhej di gayi hai.'
                : 'Email send nahi ho saki — customer ka valid email check karein.'
        );
    }
}