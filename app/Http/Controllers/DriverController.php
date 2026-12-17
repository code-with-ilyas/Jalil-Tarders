<?php

namespace App\Http\Controllers;

use App\Mail\SaleInvoiceMail;
use App\Models\Sale;
use App\Models\Stock;
use App\Models\StockAssignment;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class DriverController extends Controller
{
    public function dashboard()
    {
        $user       = auth()->user();
        $vehicle    = $user->vehicle;
        $locationId = $vehicle?->location_id;

        $todaySales = Sale::where('driver_id', $user->id)
            ->whereDate('created_at', today())
            ->get();

        $todayCash   = $todaySales->where('payment_type', 'cash')->sum('paid_amount');
        $todayCredit = $todaySales->sum('due_amount');
        $todayTotal  = $todaySales->sum('total_amount');
        $todayCount  = $todaySales->count();

        $currentStocks = $locationId
            ? Stock::where('location_id', $locationId)
                ->with('product')
                ->where('quantity', '>', 0)
                ->get()
            : collect();

        $totalItems = $currentStocks->sum('quantity');

        $totalStockValue = $currentStocks->sum(function ($s) {
            return (float) $s->quantity * (float) ($s->product->retailPrice() ?? 0);
        });

        $todayAssignment = $locationId
            ? StockAssignment::where('to_location_id', $locationId)
                ->whereDate('assignment_date', today())
                ->with('items.product')
                ->first()
            : null;

        if ($todayAssignment) {
            foreach ($todayAssignment->items as $item) {
                $item->on_vehicle_now = (float) (Stock::where('location_id', $locationId)
                    ->where('product_id', $item->product_id)
                    ->value('quantity') ?? 0);
            }
        }

        $creditCustomers = Sale::where('driver_id', $user->id)
            ->where('due_amount', '>', 0)
            ->with('customer')
            ->latest()
            ->take(10)
            ->get();

        $recentSales = Sale::where('driver_id', $user->id)
            ->with(['customer', 'items.product'])
            ->latest()
            ->take(25)
            ->get();

        $driverPayments = \App\Models\Payment::where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                  ->orWhere('received_by_user_id', $user->id);
            })
            ->with('customer')
            ->latest()
            ->take(25)
            ->get();

        $transactions = collect();

        foreach ($recentSales as $sale) {
            $transactions->push([
                'kind'          => 'sale',
                'badge'         => 'SALE',
                'id'            => $sale->id,
                'ref'           => $sale->invoice_no,
                'customer_id'   => $sale->customer_id,
                'customer_name' => $sale->customer->name ?? 'Walk-in Customer',
                'phone'         => $sale->customer_phone ?: ($sale->customer->phone ?? ''),
                'date_display'  => $sale->created_at->format('d M, y'),
                'timestamp'     => $sale->created_at->timestamp,
                'total'         => (float) $sale->total_amount,
                'paid'          => (float) $sale->paid_amount,
                'balance'       => (float) $sale->due_amount,
                'discount'      => (float) ($sale->discount ?? 0),
                'secondary_lbl' => 'Balance',
                'payment_type'  => strtoupper((string) $sale->payment_type),
                'view_url'      => route('driver.sale.show', $sale),
                'print_url'     => route('driver.sale.show', ['sale' => $sale->id, 'print' => 1]),
                'items'         => $sale->items->map(fn ($i) => [
                    'name'       => $i->product->name ?? 'Product',
                    'qty'        => (float) $i->quantity,
                    'unit'       => $i->unit,
                    'unit_price' => (float) $i->unit_price,
                    'total'      => (float) $i->total,
                ])->values(),
            ]);
        }

        foreach ($driverPayments as $pay) {
            $transactions->push([
                'kind'          => 'payment',
                'badge'         => 'PAYMENT-IN',
                'id'            => $pay->id,
                'ref'           => $pay->reference_no ?: ('PAY-' . $pay->id),
                'customer_id'   => $pay->customer_id,
                'customer_name' => $pay->customer->name ?? 'Customer',
                'phone'         => $pay->customer->phone ?? '',
                'date_display'  => $pay->created_at->format('d M, y'),
                'timestamp'     => $pay->created_at->timestamp,
                'total'         => (float) $pay->amount,
                'paid'          => (float) $pay->amount,
                'balance'       => (float) $pay->amount,
                'secondary_lbl' => ucfirst((string) ($pay->payment_method ?: 'Cash')),
                'payment_type'  => 'PAYMENT',
                'view_url'      => route('payments.index'),
                'print_url'     => route('payments.print', ['payment' => $pay->id, 'back' => route('driver.dashboard')]),
            ]);
        }

        $transactions = $transactions->sortByDesc('timestamp')->take(40)->values();

        $parties = \App\Models\Customer::where('is_active', true)
            ->withSum('sales', 'due_amount')
            ->withMax('sales', 'created_at')
            ->orderByDesc('sales_sum_due_amount')
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'email', 'type'])
            ->map(function ($c) {
                $due = max(0, (float) ($c->sales_sum_due_amount ?? 0));
                $lastDate = $c->sales_max_created_at
                    ? \Carbon\Carbon::parse($c->sales_max_created_at)->format('d M, y')
                    : null;

                return [
                    'id'          => $c->id,
                    'name'        => $c->name,
                    'phone'       => $c->phone ?? '',
                    'email'       => $c->email ?? '',
                    'type'        => $c->type ?? 'retail',
                    'due'         => $due,
                    'last_date'   => $lastDate,
                    'ledger_url'  => route('baqaya.show', $c->id),
                    'pos_url'     => route('driver.pos', ['customer_id' => $c->id]),
                ];
            })
            ->values();

        return view('driver.dashboard', compact(
            'user',
            'vehicle',
            'locationId',
            'todayCash',
            'todayCredit',
            'todayTotal',
            'todayCount',
            'currentStocks',
            'totalItems',
            'totalStockValue',
            'todayAssignment',
            'creditCustomers',
            'recentSales',
            'transactions',
            'parties'
        ));
    }

    // ==========================================
    // Driver Sales List
    // ==========================================
    public function sales()
    {
        $user = auth()->user();

        $sales = Sale::where('driver_id', $user->id)
            ->with(['customer', 'items.product'])
            ->latest()
            ->paginate(20);

        return view('driver.sales', compact('sales'));
    }

    // ==========================================
    // Driver Sale Detail
    // ==========================================
    public function showSale(Sale $sale)
    {
        if (is_null($sale->driver_id) || (int) $sale->driver_id !== (int) auth()->id()) {
            abort(403, 'Unauthorized');
        }

        $sale->load(['customer', 'items.product', 'location']);
        return view('driver.sale-show', compact('sale'));
    }

    // ==========================================
    // Driver POS - Form
    // ==========================================
    public function pos()
    {
        $user    = auth()->user();
        $vehicle = $user->vehicle;

        if (!$vehicle) {
            return redirect()->route('driver.dashboard')
                ->with('error', 'No vehicle assigned to you.');
        }

        $locationId = $vehicle->location_id;

        $stocks = Stock::where('location_id', $locationId)
            ->where('quantity', '>', 0)
            ->with('product')
            ->get();

        $productsData = $stocks->map(function ($stock) {
            $p = $stock->product;
            return [
                'id'              => $p->id,
                'name'            => $p->name,
                'sku'             => $p->sku,
                'retail_price'    => (float) $p->retailPrice(),
                'unit'            => $p->unit,
                'available_stock' => (float) $stock->quantity,
            ];
        })->values();

        $customers = \App\Models\Customer::where('is_active', true)
            ->withSum('sales', 'due_amount')
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'email', 'type']);

        $nextInvoicePreview = 'DRV-' . ((Sale::max('id') ?? 0) + 1);

        return view('driver.pos', compact('productsData', 'customers', 'vehicle', 'nextInvoicePreview'));
    }

    // ==========================================
    // Driver POS - Save Sale
    // ==========================================
    public function storeSale(Request $request)
    {
        $user    = auth()->user();
        $vehicle = $user->vehicle;

        if (!$vehicle) {
            return response()->json(['success' => false, 'message' => 'No vehicle assigned.']);
        }

        $request->validate([
            'client_ref'         => 'nullable|string|max:64',
            'customer_id'        => 'nullable|exists:customers,id',
            'customer_phone'     => 'nullable|string|max:30',
            'customer_email'     => 'nullable|email|max:255',
            'payment_type'       => 'required|in:cash,credit,partial',
            'items'              => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity'   => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'discount'           => 'nullable|numeric|min:0',
            'paid_amount'        => 'nullable|numeric|min:0',
        ]);

        $clientRef = trim((string) $request->input('client_ref', ''));
        if ($clientRef !== '') {
            $existing = Sale::where('invoice_no', $clientRef)->first();
            if ($existing) {
                $existing->load(['items.product', 'customer']);
                return response()->json([
                    'success'    => true,
                    'duplicate'  => true,
                    'message'    => 'Sale already synced.',
                    'sale_id'    => $existing->id,
                    'email_sent' => !is_null($existing->email_sent_at),
                    'redirect'   => route('driver.sale.show', $existing->id),
                    'receipt'    => $this->buildReceiptPayload($existing, $user, $vehicle),
                ]);
            }
        }

        $sale = null;

        try {
            $sale = $this->persistDriverSale($request->all(), $user, $vehicle, $clientRef ?: null);

            // Reload sale for receipt data
            $sale->load(['items.product', 'customer']);

            // Send invoice email (same logic as main POS SaleController)
            $emailSent = $this->sendInvoiceEmail($sale);

            return response()->json([
                'success'    => true,
                'message'    => 'Sale saved successfully!',
                'sale_id'    => $sale->id,
                'email_sent' => $emailSent,
                'redirect'   => route('driver.sale.show', $sale->id),
                'receipt'    => $this->buildReceiptPayload($sale, $user, $vehicle),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Persist a driver sale cleanly inside a DB transaction (used by both live POS & offline sync).
     */
    private function persistDriverSale(array $data, $user, $vehicle, ?string $forcedInvoiceNo = null, ?string $saleDate = null): Sale
    {
        $sale = null;

        DB::transaction(function () use ($data, $user, $vehicle, $forcedInvoiceNo, $saleDate, &$sale) {
            $invoiceNo  = $forcedInvoiceNo ?: ('DRV-' . strtoupper(uniqid()));
            $locationId = $vehicle->location_id;

            $customerId    = $data['customer_id'] ?? null;
            $customerPhone = $data['customer_phone'] ?? null;
            $customerEmail = $data['customer_email'] ?? null;

            if (empty($customerId) && ($customerPhone || $customerEmail)) {
                $customer = \App\Models\Customer::create([
                    'name'      => 'Walk-in Customer',
                    'phone'     => $customerPhone,
                    'email'     => $customerEmail,
                    'type'      => 'retail',
                    'is_active' => true,
                ]);
                $customerId = $customer->id;
            }

            if (empty($customerId)) {
                $walkIn = \App\Models\Customer::firstOrCreate(
                    ['name' => 'Walk-in Customer', 'type' => 'retail'],
                    ['is_active' => true]
                );
                $customerId = $walkIn->id;
            }

            if ($customerId && ($customerPhone || $customerEmail)) {
                $existing = \App\Models\Customer::find($customerId);
                if ($existing) {
                    $updates = [];
                    if ($customerPhone && $customerPhone !== $existing->phone) {
                        $updates['phone'] = $customerPhone;
                    }
                    if ($customerEmail && $customerEmail !== $existing->email) {
                        $updates['email'] = $customerEmail;
                    }
                    if (!empty($updates)) {
                        $existing->update($updates);
                    }
                }
            }

            $totalAmount = 0;
            foreach ($data['items'] as $item) {
                $totalAmount += ((float) $item['quantity'] * (float) $item['unit_price']);
            }

            $discount    = (float) ($data['discount'] ?? 0);
            $finalAmount = max(0, $totalAmount - $discount);
            $paymentType = $data['payment_type'] ?? 'cash';

            if ($paymentType === 'cash') {
                $paidAmount = $finalAmount;
            } elseif ($paymentType === 'credit') {
                $paidAmount = 0;
            } else {
                $paidAmount = min((float) ($data['paid_amount'] ?? 0), $finalAmount);
            }

            $dueAmount      = max(0, $finalAmount - $paidAmount);
            $customerRecord = \App\Models\Customer::find($customerId);

            $sale = Sale::create([
                'invoice_no'      => $invoiceNo,
                'customer_id'     => $customerId,
                'customer_phone'  => $customerPhone ?? $customerRecord?->phone,
                'customer_email'  => $customerEmail ?? $customerRecord?->email,
                'whatsapp_number' => $customerPhone ?? $customerRecord?->phone,
                'location_id'     => $locationId,
                'driver_id'       => $user->id,
                'type'            => 'retail',
                'sub_total'       => $totalAmount,
                'discount'        => $discount,
                'total_amount'    => $finalAmount,
                'paid_amount'     => $paidAmount,
                'due_amount'      => $dueAmount,
                'payment_type'    => $paymentType,
                'is_driver_sale'  => true,
                'sale_date'       => $saleDate ?: today(),
                'created_by'      => $user->id,
            ]);

            foreach ($data['items'] as $item) {
                $product = \App\Models\Product::findOrFail($item['product_id']);
                $qty     = (float) $item['quantity'];
                $price   = (float) $item['unit_price'];

                \App\Models\SaleItem::create([
                    'sale_id'    => $sale->id,
                    'product_id' => $item['product_id'],
                    'quantity'   => $qty,
                    'unit'       => $product->unit,
                    'unit_price' => $price,
                    'total'      => $qty * $price,
                ]);

                $stock = Stock::where('location_id', $locationId)
                    ->where('product_id', $item['product_id'])
                    ->first();

                if ($stock) {
                    $stock->decrement('quantity', $qty);
                }

                StockMovement::create([
                    'from_location_id' => $locationId,
                    'product_id'       => $item['product_id'],
                    'quantity'         => $qty,
                    'type'             => 'sale',
                    'reference_type'   => Sale::class,
                    'reference_id'     => $sale->id,
                    'created_by'       => $user->id,
                ]);
            }
        });

        return $sale;
    }

    private function buildReceiptPayload(Sale $sale, $user, $vehicle): array
    {
        return [
            'invoice_no'   => $sale->invoice_no,
            'date'         => $sale->created_at->format('d M Y, h:i A'),
            'customer'     => $sale->customer?->name ?? 'Walk-in Customer',
            'phone'        => $sale->customer_phone ?? $sale->customer?->phone ?? '',
            'email'        => $sale->customer_email ?? $sale->customer?->email ?? '',
            'driver'       => $user->name,
            'vehicle'      => $vehicle->plate_number,
            'payment_type' => $sale->payment_type,
            'total'        => (float) $sale->total_amount,
            'paid'         => (float) $sale->paid_amount,
            'due'          => (float) $sale->due_amount,
            'items'        => $sale->items->map(fn ($i) => [
                'name'       => $i->product->name,
                'qty'        => (float) $i->quantity,
                'unit'       => $i->unit,
                'unit_price' => (float) $i->unit_price,
                'total'      => (float) $i->total,
            ])->values(),
        ];
    }

    // ==========================================
    // OFFLINE-FIRST PWA SYNC ENDPOINTS
    // ==========================================
    public function offlineBootstrap(Request $request)
    {
        if (!\App\Models\SiteSetting::isDriverOfflineEnabled()) {
            return response()->json([
                'success' => false,
                'message' => 'Offline Driver Mode is disabled by Super Admin.',
            ], 403);
        }

        // Phase 4: device register/update
        app(\App\Services\OfflineSyncAuditService::class)->touchDevice(
            auth()->user(),
            $request->query('device_id'),
            $request->query('device_label'),
            \App\Models\OfflineDevice::SOURCE_DRIVER,
            snapshot: true
        );

        return response()->json($this->buildBootstrapData(auth()->user()));
    }

    public function offlineSync(Request $request)
    {
        if (!\App\Models\SiteSetting::isDriverOfflineEnabled()) {
            return response()->json([
                'success' => false,
                'message' => 'Offline Driver Mode is disabled by Super Admin.',
            ], 403);
        }
        $request->validate([
            'operations'              => 'required|array|min:1|max:200',
            'operations.*.client_ref' => 'required|string|max:64',
            'operations.*.kind'       => 'required|in:customer,sale,payment,stock_return',
            'operations.*.payload'    => 'required|array',
        ]);

        $user            = auth()->user();
        $vehicle         = $user->vehicle;
        $results         = [];
        $tempCustomerMap = [];
        $syncedCount     = 0;

        foreach ($request->input('operations', []) as $op) {
            $clientRef = trim((string) ($op['client_ref'] ?? ''));
            $kind      = $op['kind'] ?? '';
            $payload   = $op['payload'] ?? [];

            try {
                if ($kind === 'customer') {
                    $name  = trim((string) ($payload['name'] ?? ''));
                    $phone = trim((string) ($payload['phone'] ?? '')) ?: null;
                    $type  = in_array($payload['type'] ?? '', ['retail', 'wholesale'], true) ? $payload['type'] : 'retail';
                    $tempId = (string) ($payload['temp_id'] ?? '');

                    if ($name === '') {
                        $results[] = ['client_ref' => $clientRef, 'kind' => $kind, 'status' => 'error', 'message' => 'Customer name missing'];
                        continue;
                    }

                    $customer = null;
                    if ($phone) {
                        $customer = \App\Models\Customer::where('phone', $phone)->first();
                    }
                    if (!$customer) {
                        $customer = \App\Models\Customer::create([
                            'name'      => $name,
                            'phone'     => $phone,
                            'type'      => $type,
                            'is_active' => true,
                        ]);
                    }

                    if ($tempId !== '') {
                        $tempCustomerMap[$tempId] = $customer->id;
                    }
                    $syncedCount++;
                    $results[] = [
                        'client_ref' => $clientRef,
                        'kind'       => $kind,
                        'status'     => 'synced',
                        'temp_id'    => $tempId,
                        'server_id'  => $customer->id,
                        'customer'   => ['id' => $customer->id, 'name' => $customer->name, 'phone' => $customer->phone ?? ''],
                    ];
                } elseif ($kind === 'sale') {
                    if (!$vehicle) {
                        $results[] = ['client_ref' => $clientRef, 'kind' => $kind, 'status' => 'error', 'message' => 'No vehicle assigned.'];
                        continue;
                    }

                    $existing = Sale::where('invoice_no', $clientRef)->first();
                    if ($existing) {
                        $results[] = ['client_ref' => $clientRef, 'kind' => $kind, 'status' => 'duplicate', 'server_id' => $existing->id];
                        continue;
                    }

                    $items = $payload['items'] ?? [];
                    if (!is_array($items) || count($items) === 0) {
                        $results[] = ['client_ref' => $clientRef, 'kind' => $kind, 'status' => 'error', 'message' => 'Empty cart items.'];
                        continue;
                    }

                    $resolvedCustId = $payload['customer_id'] ?? null;
                    $tempCid        = (string) ($payload['temp_customer_id'] ?? '');
                    if (!$resolvedCustId && $tempCid !== '' && isset($tempCustomerMap[$tempCid])) {
                        $resolvedCustId = $tempCustomerMap[$tempCid];
                    }
                    if (!$resolvedCustId && !empty($payload['temp_customer_name'])) {
                        $foundByName = \App\Models\Customer::where('name', $payload['temp_customer_name'])->first();
                        $resolvedCustId = $foundByName?->id;
                    }

                    $saleData = [
                        'customer_id'    => $resolvedCustId,
                        'customer_phone' => $payload['customer_phone'] ?? null,
                        'customer_email' => $payload['customer_email'] ?? null,
                        'payment_type'   => in_array($payload['payment_type'] ?? '', ['cash', 'credit', 'partial'], true) ? $payload['payment_type'] : 'cash',
                        'discount'       => max(0, (float) ($payload['discount'] ?? 0)),
                        'paid_amount'    => max(0, (float) ($payload['paid_amount'] ?? 0)),
                        'items'          => $items,
                    ];

                    $saleDate = null;
                    if (!empty($payload['offline_created_at'])) {
                        try {
                            $saleDate = \Carbon\Carbon::parse($payload['offline_created_at'])->toDateString();
                        } catch (\Throwable) {
                            $saleDate = null;
                        }
                    }

                    $sale = $this->persistDriverSale($saleData, $user, $vehicle, $clientRef, $saleDate);
                    $sale->load(['items.product', 'customer']);
                    $this->sendInvoiceEmail($sale);

                    $syncedCount++;
                    $results[] = [
                        'client_ref' => $clientRef,
                        'kind'       => $kind,
                        'status'     => 'synced',
                        'server_id'  => $sale->id,
                        'invoice_no' => $sale->invoice_no,
                    ];
                } elseif ($kind === 'payment') {
                    $existing = \App\Models\Payment::where('reference_no', $clientRef)->first();
                    if ($existing) {
                        $results[] = ['client_ref' => $clientRef, 'kind' => $kind, 'status' => 'duplicate', 'server_id' => $existing->id];
                        continue;
                    }

                    $resolvedCustId = $payload['customer_id'] ?? null;
                    $tempCid        = (string) ($payload['temp_customer_id'] ?? '');
                    if (!$resolvedCustId && $tempCid !== '' && isset($tempCustomerMap[$tempCid])) {
                        $resolvedCustId = $tempCustomerMap[$tempCid];
                    }
                    $customer = $resolvedCustId ? \App\Models\Customer::find($resolvedCustId) : null;
                    $amount   = (float) ($payload['amount'] ?? 0);

                    if (!$customer || $amount <= 0) {
                        $results[] = ['client_ref' => $clientRef, 'kind' => $kind, 'status' => 'error', 'message' => 'Invalid customer or payment amount.'];
                        continue;
                    }

                    $method = in_array($payload['payment_method'] ?? '', ['cash', 'bank', 'jazzcash', 'easypaisa', 'cheque'], true)
                        ? $payload['payment_method']
                        : 'cash';

                    $payment = null;
                    DB::transaction(function () use ($customer, $amount, $method, $clientRef, $payload, $user, &$payment) {
                        $payment = \App\Models\Payment::create([
                            'customer_id'         => $customer->id,
                            'amount'              => $amount,
                            'payment_method'      => $method,
                            'reference_no'        => $clientRef,
                            'notes'               => $payload['notes'] ?? 'Offline Driver Collection',
                            'received_by_user_id' => $user->id,
                            'received_by_name'    => trim((string) ($payload['received_by_name'] ?? '')) ?: $user->name,
                            'created_by'          => $user->id,
                        ]);

                        $remainingAmount = $amount;
                        $sales = Sale::where('customer_id', $customer->id)
                            ->where('due_amount', '>', 0)
                            ->orderBy('created_at', 'asc')
                            ->get();

                        foreach ($sales as $sale) {
                            if ($remainingAmount <= 0) {
                                break;
                            }
                            if ((float) $sale->due_amount <= $remainingAmount) {
                                $remainingAmount -= (float) $sale->due_amount;
                                $sale->update([
                                    'paid_amount' => (float) $sale->paid_amount + (float) $sale->due_amount,
                                    'due_amount'  => 0,
                                ]);
                            } else {
                                $sale->update([
                                    'paid_amount' => (float) $sale->paid_amount + $remainingAmount,
                                    'due_amount'  => (float) $sale->due_amount - $remainingAmount,
                                ]);
                                $remainingAmount = 0;
                            }
                        }
                    });

                    $syncedCount++;
                    $results[] = [
                        'client_ref' => $clientRef,
                        'kind'       => $kind,
                        'status'     => 'synced',
                        'server_id'  => $payment?->id,
                    ];
                } elseif ($kind === 'stock_return') {
                    // Driver offline stock return — gaari ka bacha stock warehouse wapas.
                    // Zyada quantity cap ho jati hai aur farq Admin Review mein jata hai.
                    if (!$vehicle) {
                        $results[] = ['client_ref' => $clientRef, 'kind' => $kind, 'status' => 'error', 'message' => 'No vehicle assigned.'];
                        continue;
                    }

                    $existingMovement = \App\Models\StockMovement::where('tenant_id', $user->tenant_id)
                        ->where('client_ref', $clientRef)
                        ->first();
                    if ($existingMovement) {
                        $results[] = ['client_ref' => $clientRef, 'kind' => $kind, 'status' => 'duplicate', 'server_id' => $existingMovement->reference_id];
                        continue;
                    }

                    $assignment = null;
                    if (is_numeric($payload['assignment_id'] ?? null)) {
                        $assignment = StockAssignment::find((int) $payload['assignment_id']);
                    }
                    if (!$assignment || (int) $assignment->vehicle_id !== (int) $vehicle->id) {
                        $results[] = ['client_ref' => $clientRef, 'kind' => $kind, 'status' => 'error', 'message' => 'Assignment is gaari ki nahi hai.'];
                        continue;
                    }
                    if ($assignment->status === 'returned') {
                        $results[] = ['client_ref' => $clientRef, 'kind' => $kind, 'status' => 'error', 'message' => 'Already fully returned.'];
                        continue;
                    }

                    $items = [];
                    foreach (($payload['items'] ?? []) as $raw) {
                        if (!is_array($raw)) {
                            continue;
                        }
                        $qty = $raw['quantity'] ?? null;
                        if (!is_numeric($qty) || (float) $qty <= 0) {
                            continue;
                        }
                        $item = ['quantity' => (float) $qty];
                        if (is_numeric($raw['assignment_item_id'] ?? null)) {
                            $item['assignment_item_id'] = (int) $raw['assignment_item_id'];
                        }
                        if (is_numeric($raw['product_id'] ?? null)) {
                            $item['product_id'] = (int) $raw['product_id'];
                        }
                        if (isset($item['assignment_item_id']) || isset($item['product_id'])) {
                            $items[] = $item;
                        }
                    }
                    if (count($items) === 0) {
                        $results[] = ['client_ref' => $clientRef, 'kind' => $kind, 'status' => 'error', 'message' => 'Return quantity missing.'];
                        continue;
                    }

                    $returnResult = DB::transaction(function () use ($assignment, $items, $user, $clientRef) {
                        $result = app(\App\Services\StockAssignmentService::class)->processStockReturn(
                            $assignment,
                            $items,
                            $user,
                            ['client_ref' => $clientRef]
                        );

                        foreach ($result['excesses'] as $ex) {
                            \App\Models\OfflineSyncReview::create([
                                'type'           => \App\Models\OfflineSyncReview::TYPE_STOCK_RETURN_EXCESS,
                                'reference_type' => StockAssignment::class,
                                'reference_id'   => $assignment->id,
                                'product_id'     => $ex['product_id'],
                                'location_id'    => $assignment->from_location_id,
                                'requested_qty'  => $ex['requested_qty'],
                                'available_qty'  => $ex['available_qty'],
                                'shortfall_qty'  => $ex['shortfall_qty'],
                                'status'         => \App\Models\OfflineSyncReview::STATUS_PENDING,
                            ]);
                        }

                        return $result;
                    });

                    if ($returnResult['moved_total'] <= 0 && count($returnResult['excesses']) === 0) {
                        $results[] = ['client_ref' => $clientRef, 'kind' => $kind, 'status' => 'error', 'message' => 'No returnable stock on vehicle.'];
                        continue;
                    }

                    $syncedCount++;
                    $results[] = [
                        'client_ref' => $clientRef,
                        'kind'       => $kind,
                        'status'     => count($returnResult['excesses']) > 0 ? 'review' : 'synced',
                        'server_id'  => $assignment->id,
                        'moved_total' => $returnResult['moved_total'],
                        'message'    => count($returnResult['excesses']) > 0
                            ? 'Stock return sync ho gaya, zyada quantity Admin Review mein gayi hai.'
                            : 'Stock returned to warehouse.',
                    ];
                }
            } catch (\Throwable $e) {
                $results[] = [
                    'client_ref' => $clientRef,
                    'kind'       => $kind,
                    'status'     => 'error',
                    'message'    => $e->getMessage(),
                ];
            }
        }

        // Phase 4: sync history/audit — har batch ka record
        $statusCounts = collect($results)->countBy(fn ($r) => $r['status'] ?? 'error');
        app(\App\Services\OfflineSyncAuditService::class)->recordSync(
            $user,
            $request->input('device_id'),
            $request->input('device_label'),
            \App\Models\OfflineSyncLog::SOURCE_DRIVER,
            count($request->input('operations', [])),
            (int) ($statusCounts['synced'] ?? 0),
            (int) ($statusCounts['duplicate'] ?? 0),
            (int) ($statusCounts['review'] ?? 0),
            (int) ($statusCounts['error'] ?? 0)
        );

        return response()->json([
            'success'      => true,
            'synced_count' => $syncedCount,
            'results'      => $results,
            'bootstrap'    => $this->buildBootstrapData($user),
        ]);
    }

    private function buildBootstrapData($user): array
    {
        $vehicle    = $user->vehicle;
        $locationId = $vehicle?->location_id;

        $stocks = $locationId
            ? Stock::where('location_id', $locationId)->where('quantity', '>', 0)->with('product')->get()
            : collect();

        $products = $stocks->filter(fn ($s) => (bool) $s->product)->map(function ($stock) {
            $p = $stock->product;
            return [
                'id'              => $p->id,
                'name'            => $p->name,
                'sku'             => $p->sku,
                'retail_price'    => (float) $p->retailPrice(),
                'unit'            => $p->unit,
                'available_stock' => (float) $stock->quantity,
            ];
        })->values();

        $customers = \App\Models\Customer::where('is_active', true)
            ->withSum('sales', 'due_amount')
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'email', 'type'])
            ->map(fn ($c) => [
                'id'    => $c->id,
                'name'  => $c->name,
                'phone' => $c->phone ?? '',
                'email' => $c->email ?? '',
                'type'  => $c->type ?? 'retail',
                'due'   => max(0, (float) ($c->sales_sum_due_amount ?? 0)),
            ])->values();

        // Offline stock return ke liye open assignments (gaari ke)
        $assignments = collect();
        if ($vehicle) {
            $assignments = StockAssignment::where('vehicle_id', $vehicle->id)
                ->whereIn('status', ['completed', 'partial_returned'])
                ->with(['items.product', 'fromLocation:id,name'])
                ->latest()
                ->limit(50)
                ->get()
                ->map(function ($a) {
                    return [
                        'id'               => $a->id,
                        'assignment_no'    => $a->assignment_no,
                        'from_location_id' => $a->from_location_id,
                        'from_name'        => $a->fromLocation?->name ?? '',
                        'status'           => $a->status,
                        'items'            => $a->items->map(function ($i) use ($a) {
                            $onVehicle = max(0.0, (float) (Stock::where('location_id', $a->to_location_id)
                                ->where('product_id', $i->product_id)
                                ->value('quantity') ?? 0));
                            $remaining = max(0.0, (float) $i->remainingQuantity());
                            return [
                                'assignment_item_id' => $i->id,
                                'product_id'         => $i->product_id,
                                'product_name'       => $i->product?->name ?? ('Product #' . $i->product_id),
                                'quantity'           => (float) $i->quantity,
                                'returned_quantity'  => (float) ($i->returned_quantity ?? 0),
                                'remaining'          => round($remaining, 2),
                                'on_vehicle'         => round($onVehicle, 2),
                                'returnable'         => round(min($onVehicle, $remaining), 2),
                            ];
                        })->values(),
                    ];
                })->values();
        }

        return [
            'driver'      => ['id' => $user->id, 'name' => $user->name, 'pin' => $user->offlinePinVerifier()],
            'vehicle'     => $vehicle ? ['id' => $vehicle->id, 'plate_number' => $vehicle->plate_number, 'location_id' => $vehicle->location_id] : null,
            'products'    => $products,
            'customers'   => $customers,
            'assignments' => $assignments,
            'csrf_token'  => csrf_token(),
            'server_time' => now()->toIso8601String(),
        ];
    }

    // ==========================================
    // Send invoice email — same helper as SaleController
    // ==========================================
    private function sendInvoiceEmail(Sale $sale): bool
    {
        $email = $sale->customer_email ?? $sale->customer?->email ?? null;

        if (empty($email)) {
            Log::info("Driver Sale #{$sale->invoice_no}: No email — skipping");
            return false;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Log::warning("Driver Sale #{$sale->invoice_no}: Invalid email — {$email}");
            return false;
        }

        try {
            Mail::to($email)->send(new SaleInvoiceMail($sale));
            $sale->update(['email_sent_at' => now()]);
            Log::info("Driver Sale #{$sale->invoice_no}: Email sent to {$email}");
            return true;
        } catch (\Exception $e) {
            Log::error("Driver Sale #{$sale->invoice_no}: Email failed — " . $e->getMessage());
            return false;
        }
    }

    // ==========================================
    // Driver Returns — list active assignments
    // ==========================================
    public function returns()
    {
        $user    = auth()->user();
        $vehicle = $user->vehicle;

        if (!$vehicle) {
            return redirect()->route('driver.dashboard')
                ->with('error', 'No vehicle assigned to you.');
        }

        $assignments = StockAssignment::where('vehicle_id', $vehicle->id)
            ->with(['fromLocation', 'toLocation', 'items.product'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $statusMap = [
            'returned'         => ['label' => 'Returned',  'class' => 'bg-gray-100 text-gray-600'],
            'partial_returned' => ['label' => 'Partial',   'class' => 'bg-orange-100 text-orange-700'],
            'completed'        => ['label' => 'Active',    'class' => 'bg-green-100 text-green-700'],
            'cancelled'        => ['label' => 'Cancelled', 'class' => 'bg-red-100 text-red-700'],
        ];

        $assignmentsJson = $assignments->getCollection()->map(function ($a) use ($statusMap) {
            $productIds = $a->items->pluck('product_id');

            $onVehicle = Stock::where('location_id', $a->to_location_id)
                ->whereIn('product_id', $productIds)
                ->sum('quantity');

            $status = $statusMap[$a->status] ?? ['label' => 'Pending', 'class' => 'bg-yellow-100 text-yellow-700'];

            return [
                'id'                 => $a->id,
                'assignment_no'      => $a->assignment_no,
                'from_name'          => $a->fromLocation->name ?? 'N/A',
                'date_display'       => $a->assignment_date ? $a->assignment_date->format('d M, Y') : '—',
                'date_raw'           => $a->assignment_date ? $a->assignment_date->format('Y-m-d') : '',
                'status'             => $a->status,
                'status_label'       => $status['label'],
                'status_badge_class' => $status['class'],
                'on_vehicle_total'   => number_format((float) $onVehicle, 2),
                'can_return'         => $a->status !== 'returned',
                'show_url'           => route('driver.stock.show', $a),
                'full_return_url'    => route('driver.stock.full-return', $a),
                'partial_return_url' => route('driver.stock.return.form', $a),
            ];
        })->values()->toArray();

        return view('driver.stock.index', compact('assignments', 'assignmentsJson', 'vehicle'));
    }

    // ==========================================
    // Driver Returns — detail / show
    // ==========================================
    public function showAssignment(StockAssignment $stockAssignment)
    {
        $vehicle = auth()->user()->vehicle;

        if (!$vehicle || (int) $stockAssignment->vehicle_id !== (int) $vehicle->id) {
            abort(403, 'This assignment does not belong to your vehicle.');
        }

        $stockAssignment->load(['fromLocation', 'toLocation', 'vehicle', 'items.product', 'createdBy']);

        return view('driver.stock.show', compact('stockAssignment'));
    }

    // ==========================================
    // Driver Returns — form for one assignment
    // ==========================================
    public function returnForm(StockAssignment $stockAssignment)
    {
        $user    = auth()->user();
        $vehicle = $user->vehicle;

        if (!$vehicle) {
            return redirect()->route('driver.dashboard')
                ->with('error', 'No vehicle assigned to you.');
        }

        if ((int) $stockAssignment->vehicle_id !== (int) $vehicle->id) {
            abort(403, 'This assignment does not belong to your vehicle.');
        }

        if ($stockAssignment->status === 'returned') {
            return redirect()->route('driver.stock.index')
                ->with('error', 'This assignment has already been fully returned.');
        }

        $stockAssignment->load('items.product', 'fromLocation', 'toLocation');

        return view('driver.stock.return', compact('stockAssignment', 'vehicle'));
    }

    // ==========================================
    // Driver Returns — process partial return
    // ==========================================
    public function processReturn(Request $request, StockAssignment $stockAssignment)
    {
        $user    = auth()->user();
        $vehicle = $user->vehicle;

        if (!$vehicle) {
            return redirect()->route('driver.dashboard')
                ->with('error', 'No vehicle assigned to you.');
        }

        if ((int) $stockAssignment->vehicle_id !== (int) $vehicle->id) {
            abort(403, 'Unauthorized.');
        }

        if ($stockAssignment->status === 'returned') {
            return redirect()->route('driver.stock.index')
                ->with('error', 'Already fully returned.');
        }

        $request->validate([
            'quantities'   => 'required|array',
            'quantities.*' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $stockAssignment, $user) {
            $anyReturned = false;

            foreach ($stockAssignment->items as $item) {
                $returnQty = (float) ($request->quantities[$item->id] ?? 0);
                if ($returnQty <= 0) continue;

                $vehicleStock = Stock::where('location_id', $stockAssignment->to_location_id)
                    ->where('product_id', $item->product_id)
                    ->first();
                $onVehicle = (float) ($vehicleStock->quantity ?? 0);

                $maxReturnable = min($onVehicle, (float) $item->remainingQuantity());

                if ($maxReturnable <= 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'quantities' => "No returnable stock for {$item->product->name}.",
                    ]);
                }

                if ($returnQty > $maxReturnable) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'quantities' => "Cannot return {$returnQty} of {$item->product->name} — only {$maxReturnable} available.",
                    ]);
                }

                $vehicleStock->decrement('quantity', $returnQty);

                $warehouseStock = Stock::firstOrCreate(
                    ['location_id' => $stockAssignment->from_location_id, 'product_id' => $item->product_id],
                    ['quantity' => 0]
                );
                $warehouseStock->increment('quantity', $returnQty);

                $item->returned_quantity = (float) ($item->returned_quantity ?? 0) + $returnQty;
                $item->save();

                StockMovement::create([
                    'from_location_id' => $stockAssignment->to_location_id,
                    'to_location_id'   => $stockAssignment->from_location_id,
                    'product_id'       => $item->product_id,
                    'quantity'         => $returnQty,
                    'type'             => 'return',
                    'reference_type'   => StockAssignment::class,
                    'reference_id'     => $stockAssignment->id,
                    'created_by'       => $user->id,
                ]);

                $anyReturned = true;
            }

            if (!$anyReturned) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'quantities' => 'Please enter at least one quantity to return.',
                ]);
            }

            $stockAssignment->refresh();
            $stillOnVehicle = $stockAssignment->items->some(function ($i) use ($stockAssignment) {
                $onVehicle = (float) (Stock::where('location_id', $stockAssignment->to_location_id)
                    ->where('product_id', $i->product_id)
                    ->value('quantity') ?? 0);
                return $onVehicle > 0;
            });

            $stockAssignment->status = $stillOnVehicle ? 'partial_returned' : 'returned';
            $stockAssignment->save();
        });

        return redirect()->route('driver.stock.index')
            ->with('success', 'Stock returned to warehouse successfully!');
    }

    // ==========================================
    // Driver Returns — full return
    // ==========================================
    public function fullReturn(StockAssignment $stockAssignment)
    {
        $user    = auth()->user();
        $vehicle = $user->vehicle;

        if (!$vehicle || (int) $stockAssignment->vehicle_id !== (int) $vehicle->id) {
            abort(403, 'This assignment does not belong to your vehicle.');
        }

        if ($stockAssignment->status === 'returned') {
            return redirect()->route('driver.stock.index')
                ->with('error', 'This assignment is already fully returned.');
        }

        DB::transaction(function () use ($stockAssignment, $user) {
            foreach ($stockAssignment->items as $item) {
                $vehicleStock = Stock::where('location_id', $stockAssignment->to_location_id)
                    ->where('product_id', $item->product_id)
                    ->first();

                $onVehicle = (float) ($vehicleStock->quantity ?? 0);
                if ($onVehicle <= 0) continue;

                $vehicleStock->decrement('quantity', $onVehicle);

                $warehouseStock = Stock::firstOrCreate(
                    ['location_id' => $stockAssignment->from_location_id, 'product_id' => $item->product_id],
                    ['quantity' => 0]
                );
                $warehouseStock->increment('quantity', $onVehicle);

                $item->returned_quantity = (float) ($item->returned_quantity ?? 0) + $onVehicle;
                $item->save();

                StockMovement::create([
                    'from_location_id' => $stockAssignment->to_location_id,
                    'to_location_id'   => $stockAssignment->from_location_id,
                    'product_id'       => $item->product_id,
                    'quantity'         => $onVehicle,
                    'type'             => 'return',
                    'reference_type'   => StockAssignment::class,
                    'reference_id'     => $stockAssignment->id,
                    'created_by'       => $user->id,
                ]);
            }

            $stockAssignment->update(['status' => 'returned']);
        });

        return redirect()->route('driver.stock.index')
            ->with('success', 'All stock currently on the vehicle has been returned to warehouse.');
    }
}