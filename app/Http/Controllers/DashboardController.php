<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\MonthlyStockReport;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\ShopOrder;
use App\Models\Stock;
use App\Models\StockAssignment;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if ($user->hasRole('Super Admin')) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->hasRole('Driver')) {
            return redirect()->route('driver.dashboard');
        }

        $isAdmin      = $user->hasRole('Admin');
        $isManager    = $user->hasRole('Warehouse Manager') || $user->hasAnyPermission(['view products', 'view warehouses', 'view stock', 'view assign-stock', 'view vehicles']);
        $isShopkeeper = $user->hasRole('Shopkeeper') || $user->hasAnyPermission(['view sales', 'view baqaya', 'view customers', 'view purchases']);

        $today     = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();

        // ==========================================
        // DATE FILTER
        // ==========================================

        $from   = Carbon::today()->startOfDay();
        $to     = Carbon::today()->endOfDay();
        $preset = 'today';

        try {
            if (request()->filled('from') && request()->filled('to')) {
                $from   = Carbon::parse(request('from'))->startOfDay();
                $to     = Carbon::parse(request('to'))->endOfDay();
                $preset = 'custom';
            } elseif (request('range') === 'week') {
                $from   = Carbon::now()->startOfWeek();
                $to     = Carbon::now()->endOfDay();
                $preset = 'week';
            } elseif (request('range') === 'month') {
                $from   = Carbon::now()->startOfMonth();
                $to     = Carbon::now()->endOfDay();
                $preset = 'month';
            }
        } catch (\Throwable $e) {
            $from   = Carbon::today()->startOfDay();
            $to     = Carbon::today()->endOfDay();
            $preset = 'today';
        }

        if ($from->gt($to)) {
            [$from, $to] = [
                $to->copy()->startOfDay(),
                $from->copy()->endOfDay()
            ];
        }

        $rangeLabel = $from->isSameDay($to)
            ? $from->format('d M Y')
            : $from->format('d M Y') . ' – ' . $to->format('d M Y');

        // ==========================================
        // SALES KPIs - SELECTED RANGE
        // ==========================================

        $salesRange = Sale::whereBetween('created_at', [$from, $to]);

        $rangeTotal = (float) (clone $salesRange)->sum('total_amount');
        $rangeCount = (clone $salesRange)->count();

        $rangeCash = (float) (clone $salesRange)
            ->selectRaw('COALESCE(SUM(CASE WHEN paid_amount > total_amount THEN total_amount ELSE paid_amount END), 0) as v')
            ->value('v');

        $rangeCredit = (float) (clone $salesRange)
            ->where('due_amount', '>', 0)
            ->sum('due_amount');

        $rangeAvg = $rangeCount > 0
            ? $rangeTotal / $rangeCount
            : 0;

        // ==========================================
        // EXPENSES KPIs
        // ==========================================

        $expenseRange = Expense::whereBetween(
            'expense_date',
            [$from->toDateString(), $to->toDateString()]
        );

        $rangeExpenseTotal = (float) (clone $expenseRange)->sum('amount');
        $rangeExpenseCount = (clone $expenseRange)->count();

        $expenseMonth = Expense::where('expense_date', '>=', $thisMonth->toDateString())
            ->where('expense_date', '<=', $to->toDateString());

        $monthExpenseTotal = (float) (clone $expenseMonth)->sum('amount');

        // ==========================================
        // PURCHASES KPIs
        // ==========================================

        $purchaseRange = Purchase::whereBetween(
            'purchase_date',
            [$from->toDateString(), $to->toDateString()]
        );

        $rangePurchaseTotal = (float) (clone $purchaseRange)->sum('total_amount');
        $rangePurchaseCount = (clone $purchaseRange)->count();
        $rangePurchasePaid  = (float) (clone $purchaseRange)->sum('paid_amount');
        $rangePurchaseDue   = (float) (clone $purchaseRange)->sum('due_amount');

        $purchaseMonth = Purchase::where('purchase_date', '>=', $thisMonth->toDateString())
            ->where('purchase_date', '<=', $to->toDateString());

        $monthPurchaseTotal = (float) (clone $purchaseMonth)->sum('total_amount');
        $monthPurchaseDue   = (float) (clone $purchaseMonth)->sum('due_amount');

        $totalPayable = (float) Purchase::where('due_amount', '>', 0)
            ->sum('due_amount');

        // ==========================================
        // GROSS / NET PROFIT
        // ==========================================

        $rangeGrossProfit = $rangeTotal - $rangePurchaseTotal;
        $rangeNetProfit   = $rangeGrossProfit - $rangeExpenseTotal;

        // ==========================================
        // SALES KPIs - TODAY / MONTH
        // ==========================================

        $salesToday = Sale::whereDate('created_at', $today);
        $salesMonth = Sale::where('created_at', '>=', $thisMonth);

        $todayTotal = (float) (clone $salesToday)->sum('total_amount');
        $todayCount = (clone $salesToday)->count();

        $todayCash = (float) (clone $salesToday)
            ->selectRaw('COALESCE(SUM(CASE WHEN paid_amount > total_amount THEN total_amount ELSE paid_amount END), 0) as v')
            ->value('v');

        $todayCredit = (float) (clone $salesToday)
            ->where('due_amount', '>', 0)
            ->sum('due_amount');

        $monthTotal = (float) (clone $salesMonth)->sum('total_amount');
        $monthCount = (clone $salesMonth)->count();

        $monthDue = (float) (clone $salesMonth)
            ->where('due_amount', '>', 0)
            ->sum('due_amount');

        // ==========================================
        // ALL-TIME RECEIVABLES
        // ==========================================

        $totalReceivable = (float) Sale::where('due_amount', '>', 0)
            ->sum('due_amount');

        // ==========================================
        // STOCK KPIs
        // ==========================================

        $totalStockQty = (float) Stock::where('quantity', '>', 0)
            ->sum('quantity');

        $lowStockThreshold = 10;

        $lowStockCount = Stock::where('quantity', '>', 0)
            ->where('quantity', '<=', $lowStockThreshold)
            ->count();

        $outOfStockCount = Stock::where('quantity', '<=', 0)
            ->count();

        // ==========================================
        // WAREHOUSE / SHOP STOCK
        // ==========================================

        $warehouseStockRows = Stock::with('product')
            ->whereHas('location', function ($q) {
                $q->whereIn('type', ['warehouse', 'shop']);
            })
            ->where('quantity', '>', 0)
            ->get();

        $warehouseQty = (float) $warehouseStockRows->sum('quantity');

        $warehouseValue = (float) $warehouseStockRows->sum(
            fn($s) => (float) $s->quantity *
                (float) ($s->product->retailPrice() ?? 0)
        );

        // ==========================================
        // VEHICLE STOCK
        // ==========================================

        $vehicleStockRows = Stock::with('product')
            ->whereHas('location', function ($q) {
                $q->where('type', 'vehicle');
            })
            ->where('quantity', '>', 0)
            ->get();

        $vehicleQty = (float) $vehicleStockRows->sum('quantity');

        $vehicleValue = (float) $vehicleStockRows->sum(
            fn($s) => (float) $s->quantity *
                (float) ($s->product->retailPrice() ?? 0)
        );

        // ==========================================
        // LAST STOCK REPORT
        // ==========================================

        $lastReport = MonthlyStockReport::latest('month')->first();

        // ==========================================
        // MONTH OVER MONTH
        // ==========================================

        $lastMonthStart = Carbon::now()
            ->subMonthNoOverflow()
            ->startOfMonth();

        $lastMonthEnd = $lastMonthStart->copy()->endOfMonth();

        $lastMonthTotal = (float) Sale::whereBetween(
            'created_at',
            [$lastMonthStart, $lastMonthEnd]
        )->sum('total_amount');

        $lastMonthCount = Sale::whereBetween(
            'created_at',
            [$lastMonthStart, $lastMonthEnd]
        )->count();

        $monthGrowth = $lastMonthTotal > 0
            ? (($monthTotal - $lastMonthTotal) / $lastMonthTotal) * 100
            : null;

        $lastMonthLabel = $lastMonthStart->format('F Y');
        $currentMonthLabel = Carbon::now()->format('F Y');

        // ==========================================
        // RECENT SALES
        // ==========================================

        $recentSales = Sale::with(['customer', 'driver'])
            ->latest()
            ->paginate(8, ['*'], 'sales_page')
            ->withQueryString();

        // ==========================================
        // RECENT EXPENSES
        // ==========================================

        $recentExpenses = Expense::with(['creator'])
            ->latest('expense_date')
            ->latest('id')
            ->paginate(8, ['*'], 'expenses_page')
            ->withQueryString();

        // ==========================================
        // RECENT PURCHASES
        // ==========================================

        $recentPurchases = Purchase::with(['supplier'])
            ->latest('purchase_date')
            ->latest('id')
            ->paginate(8, ['*'], 'purchases_page')
            ->withQueryString();

        // ==========================================
        // TOP DEBTORS
        // ==========================================

        $topDebtors = Sale::select(
            'customer_id',
            DB::raw('SUM(due_amount) as total_due')
        )
            ->where('due_amount', '>', 0)
            ->whereNotNull('customer_id')
            ->groupBy('customer_id')
            ->orderByDesc('total_due')
            ->with('customer')
            ->paginate(5, ['*'], 'debtors_page')
            ->withQueryString();

        // ==========================================
        // DRIVER PERFORMANCE
        // ==========================================

        $driverPerformance = Sale::select(
            'driver_id',
            DB::raw('COUNT(*) as sales_count'),
            DB::raw('SUM(total_amount) as total_sales'),
            DB::raw('SUM(CASE WHEN due_amount > 0 THEN due_amount ELSE 0 END) as total_due')
        )
            ->whereBetween('created_at', [$from, $to])
            ->whereNotNull('driver_id')
            ->groupBy('driver_id')
            ->with('driver')
            ->orderByDesc('total_sales')
            ->paginate(5, ['*'], 'drivers_page')
            ->withQueryString();

        // ==========================================
        // RECEIVABLES ANALYTICS
        // ==========================================

        $debtorChart = Sale::select(
            'customer_id',
            DB::raw('SUM(due_amount) as total_due')
        )
            ->where('due_amount', '>', 0)
            ->whereNotNull('customer_id')
            ->groupBy('customer_id')
            ->orderByDesc('total_due')
            ->with('customer')
            ->take(8)
            ->get()
            ->map(fn($r) => [
                'name' => $r->customer->name ?? 'Unknown',
                'value' => (float) $r->total_due,
            ])
            ->values()
            ->all();

        $driverDueChart = Sale::select(
            'driver_id',
            DB::raw('SUM(due_amount) as total_due')
        )
            ->where('due_amount', '>', 0)
            ->whereNotNull('driver_id')
            ->groupBy('driver_id')
            ->orderByDesc('total_due')
            ->with('driver')
            ->take(8)
            ->get()
            ->map(fn($r) => [
                'name' => $r->driver->name ?? 'Unknown',
                'value' => (float) $r->total_due,
            ])
            ->values()
            ->all();

        // ==========================================
        // SALES TREND
        // ==========================================

        $chartEnd = $to->copy()->endOfDay();

        $chartStart = $from->isSameDay($to)
            ? $to->copy()->subDays(6)->startOfDay()
            : $from->copy()->startOfDay();

        $capStart = $chartEnd->copy()->subDays(61)->startOfDay();

        if ($chartStart->lt($capStart)) {
            $chartStart = $capStart;
        }

        $dailyRows = Sale::whereBetween(
            'created_at',
            [$chartStart, $chartEnd]
        )
            ->selectRaw('
                DATE(created_at) as d,
                SUM(total_amount) as s,
                SUM(
                    CASE
                        WHEN paid_amount > total_amount
                        THEN total_amount
                        ELSE paid_amount
                    END
                ) as c
            ')
            ->groupBy('d')
            ->get()
            ->keyBy('d');

        $trend = [];

        $cursor = $chartStart->copy();

        while ($cursor->lte($chartEnd)) {
            $row = $dailyRows[$cursor->toDateString()] ?? null;

            $trend[] = [
                'label' => $cursor->format('D'),
                'date' => $cursor->format('d M'),
                'sales' => (float) ($row->s ?? 0),
                'paid' => (float) ($row->c ?? 0),
            ];

            $cursor->addDay();
        }

        $trendMax = max(
            array_merge(
                array_column($trend, 'sales'),
                array_column($trend, 'paid')
            )
        ) ?: 1;

        // ==========================================
        // ACTIVE ASSIGNMENTS
        // ==========================================

        $activeAssignments = StockAssignment::with([
            'vehicle',
            'toLocation',
            'fromLocation',
            'items'
        ])
            ->whereNotIn('status', ['returned', 'cancelled'])
            ->latest()
            ->paginate(5, ['*'], 'assignments_page')
            ->withQueryString();

        // ==========================================
        // COUNTS
        // ==========================================

        $customerCount = Customer::count();
        $productCount = Product::count();
        $unitCount = Schema::hasTable('units') ? Unit::count() : 6;
        $categoryCount = Schema::hasTable('categories')
            ? Category::count()
            : Product::whereNotNull('category')->where('category', '!=', '')->distinct('category')->count('category');

        // ==========================================
        // ADMIN SYSTEM STATS
        // ==========================================

        $systemStats = null;

        if ($isAdmin) {
            $authUser = auth()->user();
            $tenantUsersCount = User::whereDoesntHave('roles', fn ($q) => $q->where('name', 'Super Admin'))
                ->when($authUser && !$authUser->isSuperAdmin(), fn ($q) => $q->where('tenant_id', $authUser->tenant_id))
                ->count();

            $systemStats = [
                'total_users' => $tenantUsersCount,
                'total_roles' => Role::where('name', '!=', 'Super Admin')->count(),
                'total_permissions' => Permission::count(),
                'total_vehicles' => Vehicle::count(),
                'total_products' => $productCount,
                'total_categories' => $categoryCount,
                'total_units' => $unitCount,
                'total_customers' => $customerCount,
            ];
        }

        // ==========================================
        // LOW STOCK ITEMS
        // ==========================================

        $lowStockItems = Stock::with(['product', 'location'])
            ->where('quantity', '>', 0)
            ->where('quantity', '<=', $lowStockThreshold)
            ->orderBy('quantity')
            ->take(5)
            ->get();

        // ==========================================
        // SYSTEM HEALTH ALERTS
        // ==========================================

        $healthAlerts = [];

        if ($isAdmin) {

            $negativeStocks = Stock::where('quantity', '<', 0)->count();

            if ($negativeStocks > 0) {
                $healthAlerts[] = [
                    'type' => 'error',
                    'title' => 'Negative stock detected',
                    'message' => "{$negativeStocks} stock row(s) have quantity < 0. Fix the affected rows in Stocks.",
                    'url' => route('stocks.index'),
                    'label' => 'Open Stocks',
                ];
            }

            $expectedLastMonth = Carbon::now()
                ->subMonthNoOverflow()
                ->format('Y-m');

            if ($lastReport && $lastReport->month < $expectedLastMonth) {
                $healthAlerts[] = [
                    'type' => 'warning',
                    'title' => 'Stock reports behind',
                    'message' => 'Last closed report is ' . $lastReport->monthLabel() . '. A month has been skipped. Run the generator to catch up.',
                    'url' => route('reports.stock.index'),
                    'label' => 'View Reports',
                ];
            }

            if ($totalPayable > 0) {
                $healthAlerts[] = [
                    'type' => 'warning',
                    'title' => 'Outstanding supplier payables',
                    'message' => 'PKR ' . number_format($totalPayable, 0) . ' is owed to suppliers across all open purchases.',
                    'url' => route('purchases.index'),
                    'label' => 'View Purchases',
                ];
            }
        }

        // ==========================================
        // SHOP ORDERS CARDS (module ON + permission ho tab hi)
        // ==========================================

        $shopOrders = null;

        if (($user->tenant?->hasModule('shop_orders') ?? false)
            && ($isAdmin || $user->can('view shop orders'))) {
            $shopOrders = [
                'pending'            => ShopOrder::where('status', ShopOrder::STATUS_PENDING)->count(),
                'todayCount'         => ShopOrder::whereDate('created_at', $today)->count(),
                'todayValue'         => (float) ShopOrder::whereDate('created_at', $today)
                    ->where('status', '!=', ShopOrder::STATUS_CANCELLED)
                    ->sum('total'),
                'dispatched'         => ShopOrder::where('status', ShopOrder::STATUS_DISPATCHED)->count(),
                'monthValue'         => (float) ShopOrder::where('created_at', '>=', $thisMonth)
                    ->where('status', '!=', ShopOrder::STATUS_CANCELLED)
                    ->sum('total'),
                'monthDeliveredValue' => (float) ShopOrder::where('created_at', '>=', $thisMonth)
                    ->where('status', ShopOrder::STATUS_DELIVERED)
                    ->sum('total'),
            ];
        }

        // ==========================================
        // SECONDARY SALES KPI STRIP
        // ==========================================

        $kpiSales = [
            [
                'label' => 'Average Sale',
                'value' => 'PKR ' . number_format($rangeAvg, 0),
                'sub' => 'Per transaction',
            ],
            [
                'label' => 'Total Transactions',
                'value' => number_format($rangeCount),
                'sub' => 'Selected period',
            ],
            [
                'label' => 'Cash Collected',
                'value' => 'PKR ' . number_format($rangeCash, 0),
                'sub' => 'Selected period',
            ],
            [
                'label' => 'Credit Sales',
                'value' => 'PKR ' . number_format($rangeCredit, 0),
                'sub' => 'Outstanding in period',
            ],
        ];

        // ==========================================
        // STOCK KPI STRIP
        // ==========================================

        $kpiStock = [
            [
                'label' => 'Total Stock',
                'value' => number_format($totalStockQty, 0),
                'sub' => 'Available quantity',
            ],
            [
                'label' => 'Low Stock',
                'value' => number_format($lowStockCount),
                'sub' => 'Items need attention',
            ],
            [
                'label' => 'Out of Stock',
                'value' => number_format($outOfStockCount),
                'sub' => 'Items unavailable',
            ],
            [
                'label' => 'Warehouse Stock',
                'value' => number_format($warehouseQty, 0),
                'sub' => 'Warehouse and shop',
            ],
            [
                'label' => 'Vehicle Stock',
                'value' => number_format($vehicleQty, 0),
                'sub' => 'Stock in vehicles',
            ],
        ];

        // ==========================================
        // PROFIT KPI STRIP
        // ==========================================

        $kpiProfit = [
            [
                'label' => 'Gross Profit',
                'value' => 'PKR ' . number_format($rangeGrossProfit, 0),
                'sub' => 'Sales minus purchases',
            ],
            [
                'label' => 'Net Profit',
                'value' => 'PKR ' . number_format($rangeNetProfit, 0),
                'sub' => 'After expenses',
            ],
        ];

        // ==========================================
        // MOBILE HOME FEED DATA (TRANSACTIONS & PARTIES)
        // ==========================================
        $mobilePayments = \App\Models\Payment::with('customer')
            ->latest()
            ->take(20)
            ->get();

        $mobileTransactions = collect();
        foreach ($recentSales as $ms) {
            $mobileTransactions->push([
                'kind'          => 'sale',
                'badge'         => 'SALE',
                'id'            => $ms->id,
                'ref'           => $ms->invoice_no ?: ('SALE-' . $ms->id),
                'customer_id'   => $ms->customer_id,
                'customer_name' => $ms->customer->name ?? 'Walk-in Customer',
                'phone'         => $ms->customer_phone ?: ($ms->customer->phone ?? ''),
                'date_display'  => optional($ms->created_at)->format('d M, y') ?? '—',
                'timestamp'     => optional($ms->created_at)->timestamp ?? 0,
                'total'         => (float) $ms->total_amount,
                'balance'       => (float) $ms->due_amount,
                'secondary_lbl' => 'Balance',
                'view_url'      => route('sales.show', $ms->id),
                'print_url'     => route('sales.print', ['sale' => $ms->id, 'back' => route('dashboard')]),
            ]);
        }
        foreach ($mobilePayments as $mp) {
            $mobileTransactions->push([
                'kind'          => 'payment',
                'badge'         => 'PAYMENT-IN',
                'id'            => $mp->id,
                'ref'           => $mp->reference_no ?: ('PAY-' . $mp->id),
                'customer_id'   => $mp->customer_id,
                'customer_name' => $mp->customer->name ?? 'Customer',
                'phone'         => $mp->customer->phone ?? '',
                'date_display'  => optional($mp->created_at)->format('d M, y') ?? '—',
                'timestamp'     => optional($mp->created_at)->timestamp ?? 0,
                'total'         => (float) $mp->amount,
                'balance'       => (float) $mp->amount,
                'secondary_lbl' => ucfirst((string) ($mp->payment_method ?: 'Cash')),
                'view_url'      => route('payments.index'),
                'print_url'     => route('payments.print', ['payment' => $mp->id, 'back' => route('dashboard')]),
            ]);
        }
        $mobileTransactions = $mobileTransactions->sortByDesc('timestamp')->take(35)->values();

        $mobileParties = Customer::where('is_active', true)
            ->withSum('sales', 'due_amount')
            ->withMax('sales', 'created_at')
            ->orderByDesc('sales_sum_due_amount')
            ->orderBy('name')
            ->take(100)
            ->get(['id', 'name', 'phone', 'email', 'type'])
            ->map(function ($mc) {
                $due = max(0, (float) ($mc->sales_sum_due_amount ?? 0));
                $lastDate = $mc->sales_max_created_at
                    ? Carbon::parse($mc->sales_max_created_at)->format('d M, y')
                    : null;

                return [
                    'id'         => $mc->id,
                    'name'       => $mc->name,
                    'phone'      => $mc->phone ?? '',
                    'type'       => $mc->type ?? 'retail',
                    'due'        => $due,
                    'last_date'  => $lastDate,
                    'ledger_url' => route('customers.ledger', $mc->id),
                    'pos_url'    => route('sales.create', ['customer_id' => $mc->id]),
                ];
            })
            ->values();

        // ==========================================
        // RETURN DASHBOARD VIEW
        // ==========================================

        return view('dashboard', compact(
            'user',
            'isAdmin',
            'isManager',
            'isShopkeeper',

            // Filter
            'from',
            'to',
            'preset',
            'rangeLabel',

            // Sales range KPIs
            'rangeTotal',
            'rangeCount',
            'rangeCash',
            'rangeCredit',
            'rangeAvg',
            'totalReceivable',

            // Expense KPIs
            'rangeExpenseTotal',
            'rangeExpenseCount',
            'monthExpenseTotal',

            // Purchase KPIs
            'rangePurchaseTotal',
            'rangePurchaseCount',
            'rangePurchasePaid',
            'rangePurchaseDue',
            'monthPurchaseTotal',
            'monthPurchaseDue',
            'totalPayable',

            // Profit
            'rangeGrossProfit',
            'rangeNetProfit',

            // Today / Month
            'todayTotal',
            'todayCount',
            'todayCash',
            'todayCredit',
            'monthTotal',
            'monthCount',
            'monthDue',

            // Stock
            'totalStockQty',
            'lowStockCount',
            'outOfStockCount',
            'warehouseQty',
            'warehouseValue',
            'vehicleQty',
            'vehicleValue',

            // Reports
            'lastReport',
            'lastMonthTotal',
            'lastMonthCount',
            'monthGrowth',
            'lastMonthLabel',
            'currentMonthLabel',

            // Tables
            'recentSales',
            'recentExpenses',
            'recentPurchases',
            'topDebtors',
            'driverPerformance',
            'activeAssignments',
            'lowStockItems',

            // Charts
            'debtorChart',
            'driverDueChart',
            'trend',
            'trendMax',

            // KPI arrays
            'kpiSales',
            'kpiStock',
            'kpiProfit',

            // Shop Orders cards
            'shopOrders',

            // Misc
            'customerCount',
            'productCount',
            'unitCount',
            'categoryCount',
            'systemStats',
            'healthAlerts',

            // Mobile Home Feed
            'mobileTransactions',
            'mobileParties'
        ));
    }

    // ==========================================
    // LIVE SEARCH
    // ==========================================

    public function search(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        if (strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $user = auth()->user();

        $isAdmin      = $user->hasRole('Admin');
        $isManager    = $user->hasRole('Warehouse Manager') || $user->hasAnyPermission(['view products', 'view warehouses', 'view stock', 'view assign-stock', 'view vehicles']);
        $isShopkeeper = $user->hasRole('Shopkeeper') || $user->hasAnyPermission(['view sales', 'view baqaya', 'view customers', 'view purchases']);

        $results = [];

        // SALES, CUSTOMERS & PURCHASES
        if ($isAdmin || $isShopkeeper) {

            $sales = Sale::with('customer')
                ->where(function ($w) use ($q) {
                    $w->where('invoice_no', 'like', "%{$q}%")
                        ->orWhereHas('customer', function ($c) use ($q) {
                            $c->where('name', 'like', "%{$q}%")
                              ->orWhere('phone', 'like', "%{$q}%");
                        });
                })
                ->latest()
                ->limit(4)
                ->get();

            foreach ($sales as $s) {
                $results[] = [
                    'type'  => 'SALE',
                    'title' => 'Sale #' . ($s->invoice_no ?? $s->id) . ' — ' . ($s->customer->name ?? 'Walk-in'),
                    'sub'   => 'PKR ' . number_format($s->total_amount, 0) . ($s->due_amount > 0 ? ' · Due: ' . number_format($s->due_amount, 0) : ' · Paid'),
                    'url'   => route('sales.show', $s),
                    'color' => 'bg-[#0A2540]',
                ];
            }

            $customers = Customer::where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                      ->orWhere('phone', 'like', "%{$q}%");
                })
                ->limit(4)
                ->get();

            foreach ($customers as $c) {
                $results[] = [
                    'type'  => 'CUSTOMER',
                    'title' => $c->name,
                    'sub'   => ($c->phone ?? 'No phone') . ' · Ledger',
                    'url'   => route('customers.ledger', $c),
                    'color' => 'bg-[#00A651]',
                ];
            }

            $purchases = Purchase::with('supplier')
                ->where(function ($w) use ($q) {
                    $w->where('purchase_no', 'like', "%{$q}%")
                        ->orWhereHas('supplier', function ($sup) use ($q) {
                            $sup->where('name', 'like', "%{$q}%");
                        });
                })
                ->latest()
                ->limit(3)
                ->get();

            foreach ($purchases as $pur) {
                $results[] = [
                    'type'  => 'PURCHASE',
                    'title' => 'Purchase ' . ($pur->purchase_no ? '#' . $pur->purchase_no : '') . ' — ' . ($pur->supplier->name ?? 'Supplier'),
                    'sub'   => 'PKR ' . number_format($pur->total_amount, 0),
                    'url'   => route('purchases.show', $pur),
                    'color' => 'bg-[#E11D2E]',
                ];
            }
        }

        // PRODUCTS (uses `sku` column, not `code`)
        if ($isAdmin || $isManager) {

            $products = Product::where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                      ->orWhere('sku', 'like', "%{$q}%")
                      ->orWhere('category', 'like', "%{$q}%");
                })
                ->limit(4)
                ->get();

            foreach ($products as $p) {
                $results[] = [
                    'type'  => 'PRODUCT',
                    'title' => $p->name,
                    'sub'   => 'SKU: ' . ($p->sku ?? '—') . ($p->category ? ' · ' . $p->category : ''),
                    'url'   => route('products.edit', $p),
                    'color' => 'bg-[#00A651]',
                ];
            }

            if (Schema::hasTable('categories')) {
                $categories = Category::where('name', 'like', "%{$q}%")
                    ->limit(3)
                    ->get();

                foreach ($categories as $cat) {
                    $results[] = [
                        'type'  => 'CATEGORY',
                        'title' => $cat->name,
                        'sub'   => $cat->description ?: 'Product Category',
                        'url'   => route('categories.edit', $cat),
                        'color' => 'bg-[#E11D2E]',
                    ];
                }
            }

            if (Schema::hasTable('units')) {
                $units = Unit::where(function ($w) use ($q) {
                        $w->where('name', 'like', "%{$q}%")
                          ->orWhere('code', 'like', "%{$q}%");
                    })
                    ->limit(3)
                    ->get();

                foreach ($units as $u) {
                    $results[] = [
                        'type'  => 'UNIT',
                        'title' => $u->name . ' (' . $u->code . ')',
                        'sub'   => 'Applies to: ' . ucfirst($u->applies_to),
                        'url'   => route('units.edit', $u),
                        'color' => 'bg-[#0A2540]',
                    ];
                }
            }
        }

        return response()->json([
            'results' => array_slice($results, 0, 10)
        ]);
    }
}
