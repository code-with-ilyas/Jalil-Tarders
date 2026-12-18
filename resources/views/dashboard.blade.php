<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Dashboard</h2>
                <p class="text-xs sm:text-sm text-slate-500 font-medium mt-0.5">
                    Overview of today's operations &amp; performance | Updated: {{ now()->format('d M Y, h:i A') }}
                </p>
            </div>

            {{-- Live search (pill style matching reference) --}}
            <div class="relative" x-data="liveSearch()" x-init="init()" @click.outside="open = false">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                </svg>
                <input type="text" x-model="q" @input.debounce.300ms="run()" @focus="if(q.trim().length >= 2) open = true"
                       placeholder="Search transactions, sales, customers…"
                       class="jt-search-pill w-full sm:w-80 bg-slate-100 border border-slate-200 text-[#0A2540] placeholder-gray-400 pl-10 pr-4 py-2.5 text-sm focus:bg-white focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200">
                <div x-show="loading" style="display:none" class="absolute right-3.5 top-1/2 -translate-y-1/2">
                    <svg class="w-4 h-4 animate-spin text-[#E11D2E]" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                    </svg>
                </div>
                <div x-show="open && q.trim().length >= 2" style="display:none"
                     class="absolute right-0 z-50 mt-2 w-full sm:w-96 max-h-80 overflow-y-auto bg-white border border-slate-200 rounded-2xl shadow-2xl">
                    <template x-if="!loading && results.length === 0">
                        <div class="px-4 py-6 text-center text-xs font-semibold text-gray-500">No matches found</div>
                    </template>
                    <template x-for="(r, idx) in results" :key="r.url + '-' + idx">
                        <a :href="r.url" class="flex items-center gap-3 px-4 py-2.5 hover:bg-red-50 border-b border-gray-100 last:border-0 transition">
                            <span class="w-3 h-3 rounded-full shrink-0" :class="r.color"></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-xs font-bold text-[#0A2540] truncate" x-text="r.title"></span>
                                <span class="block text-[11px] font-semibold text-gray-500 truncate" x-text="r.sub"></span>
                            </span>
                            <span class="text-[10px] font-black uppercase tracking-widest text-[#E11D2E]" x-text="r.type"></span>
                        </a>
                    </template>
                </div>
            </div>
        </div>
    </x-slot>

    @push('styles')
    <style>
        .jt-search-pill {
            border-radius: 9999px;
        }
        .jt-card {
            background: #ffffff;
            border-radius: 1rem;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 20px -2px rgba(10, 37, 64, 0.06), 0 2px 6px -1px rgba(10, 37, 64, 0.04);
        }
        .jt-hero-card {
            border-radius: 1rem;
            transition: transform .18s ease, box-shadow .18s ease;
        }
        .jt-hero-card:hover {
            transform: translateY(-2px);
        }
        .jt-split-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.25rem;
            align-items: start;
        }
        @media (min-width: 1200px) {
            .jt-split-grid {
                grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
            }
        }
        .jt-donut-ring {
            transform: rotate(-90deg);
            transform-origin: 50% 50%;
        }
        .jt-pill-btn {
            border-radius: 9999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.375rem;
            padding: 0.625rem 1.15rem;
            font-size: 0.78rem;
            font-weight: 800;
            color: #ffffff;
            transition: transform .15s ease, opacity .15s ease, box-shadow .15s ease;
        }
        .jt-pill-btn:hover {
            transform: translateY(-1px);
            opacity: 0.94;
        }
        .jt-glass-stat {
            background: rgba(255, 255, 255, 0.11);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 0.75rem;
        }
        /* ADMIN MOBILE APP HOME (< 1024px ONLY — DESKTOP UNCHANGED) */
        .adm-tabs-bar {
            background: linear-gradient(135deg, var(--theme-primary, #0A2540) 0%, #123A62 100%);
            padding: 12px 14px 14px;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            border-bottom: 3px solid var(--theme-accent, #E11D2E);
            box-shadow: 0 4px 14px rgba(10, 37, 64, 0.14);
        }
        .adm-tab-pill {
            height: 38px;
            border-radius: 9999px;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1.5px solid rgba(255, 255, 255, 0.25);
            background: rgba(255, 255, 255, 0.11);
            color: #ffffff;
            cursor: pointer;
            transition: all .15s ease;
        }
        .adm-tab-pill.active {
            background: var(--theme-accent, #E11D2E);
            border-color: var(--theme-accent, #E11D2E);
            color: #ffffff;
            font-weight: 900;
            box-shadow: 0 4px 12px rgba(225, 29, 46, 0.42);
        }
        .adm-m-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 14px rgba(10, 37, 64, 0.06);
        }
        .adm-kpi-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        .adm-kpi-box {
            border-radius: 16px;
            padding: 13px 14px;
            color: #ffffff;
            box-shadow: 0 6px 16px -4px rgba(10, 37, 64, 0.22);
            display: block;
        }
        .adm-kpi-box.is-navy  { background: linear-gradient(135deg, #0A2540 0%, #123A62 100%); }
        .adm-kpi-box.is-green { background: linear-gradient(135deg, #00A651 0%, #007A3D 100%); }
        .adm-kpi-box.is-red   { background: linear-gradient(135deg, #E11D2E 0%, #B80A1A 100%); }
        .adm-kpi-box.is-slate { background: linear-gradient(135deg, #123A62 0%, #0A2540 100%); border-bottom: 3px solid #00A651; }
        .adm-quick-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 8px;
        }
        .adm-quick-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 6px;
            padding: 4px 2px;
            text-decoration: none;
            color: var(--theme-primary, #0A2540);
            background: transparent;
            border: 0;
            cursor: pointer;
        }
        .adm-quick-tray {
            width: 46px;
            height: 38px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .adm-quick-tray.red   { background: rgba(225, 29, 46, 0.11); color: var(--theme-accent, #E11D2E); }
        .adm-quick-tray.navy  { background: rgba(10, 37, 64, 0.09); color: var(--theme-primary, #0A2540); }
        .adm-quick-tray.green { background: rgba(0, 166, 81, 0.11); color: var(--theme-highlight, #00A651); }
        .adm-quick-lbl {
            font-size: 11px;
            font-weight: 700;
            color: var(--theme-primary, #0A2540);
            line-height: 1.2;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .adm-search-wrap { display: flex; align-items: center; gap: 8px; }
        .adm-search-box { flex: 1; position: relative; }
        .adm-search-box svg {
            position: absolute; left: 13px; top: 50%; transform: translateY(-50%);
            width: 18px; height: 18px; color: var(--theme-primary, #0A2540); pointer-events: none;
        }
        .adm-search-input {
            width: 100%; height: 42px; padding: 0 14px 0 40px;
            border-radius: 12px; border: 1.5px solid #cbd5e1; background: #ffffff;
            font-size: 13.5px; font-weight: 600; color: var(--theme-primary, #0A2540); outline: none;
        }
        .adm-search-input:focus { border-color: var(--theme-accent, #E11D2E); }
        .adm-filter-btn {
            width: 42px; height: 42px; border-radius: 12px; border: 1.5px solid #cbd5e1;
            background: #ffffff; color: var(--theme-primary, #0A2540);
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .adm-badge-sale {
            display: inline-block; padding: 2px 10px; border-radius: 9999px;
            font-size: 10px; font-weight: 800; letter-spacing: .04em;
            background: rgba(10, 37, 64, 0.09); color: var(--theme-primary, #0A2540);
        }
        .adm-badge-pay {
            display: inline-block; padding: 2px 10px; border-radius: 9999px;
            font-size: 10px; font-weight: 800; letter-spacing: .04em;
            background: rgba(0, 166, 81, 0.12); color: var(--theme-highlight, #00A651);
        }
        .adm-chip-btn {
            padding: 5px 12px; border-radius: 9999px; border: 1px solid #cbd5e1;
            background: #ffffff; color: #334155; font-size: 12px; font-weight: 700;
        }
        .adm-chip-btn.is-navy { background: var(--theme-primary, #0A2540); color: #fff; border-color: var(--theme-primary, #0A2540); }
        .adm-chip-btn.is-red  { background: var(--theme-accent, #E11D2E); color: #fff; border-color: var(--theme-accent, #E11D2E); }
        .adm-chip-btn.is-green{ background: var(--theme-highlight, #00A651); color: #fff; border-color: var(--theme-highlight, #00A651); }
        .adm-fab {
            position: fixed; left: 50%; transform: translateX(-50%); bottom: 74px; z-index: 38;
            height: 44px; padding: 0 22px; border-radius: 9999px;
            background: var(--theme-accent, #E11D2E); color: #ffffff;
            font-size: 13.5px; font-weight: 800; display: inline-flex; align-items: center; gap: 8px;
            box-shadow: 0 10px 24px -4px rgba(225, 29, 46, 0.45); text-decoration: none; border: 0; white-space: nowrap;
        }
        .adm-modal-sheet {
            width: 100%; max-width: 28rem; background: #ffffff;
            border-top-left-radius: 22px; border-top-right-radius: 22px; padding: 20px;
            box-shadow: 0 -10px 35px rgba(10, 37, 64, 0.22);
        }
        .jt-donut-box { width: 5rem; height: 5rem; }
        @media (min-width: 640px) {
            .jt-donut-box { width: 6rem; height: 6rem; }
        }
    </style>
    @endpush

    @php
        $short = function ($v) {
            $v = (float) $v;
            if ($v >= 1000000) return rtrim(rtrim(number_format($v / 1000000, 1), '0'), '.') . 'M';
            if ($v >= 1000)    return rtrim(rtrim(number_format($v / 1000, 1), '0'), '.') . 'k';
            return number_format($v, 0);
        };

        // SVG Trend Line Geometry
        $W = 640; $H = 210; $pl = 46; $pr = 12; $pt = 16; $pb = 28;
        $n   = count($trend);
        $max = max($trendMax, 1);
        $xs  = fn ($i) => $pl + ($n > 1 ? $i * ($W - $pl - $pr) / ($n - 1) : ($W - $pl - $pr) / 2);
        $ys  = fn ($v) => $H - $pb - ($v / $max) * ($H - $pt - $pb);

        $salesPts = []; $paidPts = [];
        foreach ($trend as $i => $p) {
            $salesPts[] = round($xs($i), 1) . ',' . round($ys($p['sales']), 1);
            $paidPts[]  = round($xs($i), 1) . ',' . round($ys($p['paid']), 1);
        }
        $areaPts = $pl . ',' . ($H - $pb) . ' ' . implode(' ', $salesPts) . ' ' . round($xs(max(0, $n - 1)), 1) . ',' . ($H - $pb);
        $xStep   = max(1, (int) ceil($n / 8));

        // Image Palette (Navy, Green, Red)
        $barHexColors = ['#0A2540', '#00A651', '#E11D2E', '#00A651', '#0A2540'];
        $barColors    = ['bg-[#0A2540]', 'bg-[#00A651]', 'bg-[#E11D2E]', 'bg-[#00A651]', 'bg-[#0A2540]', 'bg-[#E11D2E]'];

        $authUser        = auth()->user();
        $canPerm         = fn (string|array $perms): bool => $authUser && ($authUser->hasRole('Admin') || $authUser->hasAnyPermission((array) $perms));
        $canPos          = $canPerm('view sales');
        $canBaqaya       = $canPerm('view baqaya');
        $canCustomers    = $canPerm(['view customers', 'view shops', 'view baqaya']);
        $canReturns      = $canPerm('view sale returns');
        $canPurchases    = $canPerm('view purchases');
        $canExpenses     = $canPerm('view expenses');
        $canProducts     = $canPerm('view products');
        $canWarehouses   = $canPerm('view warehouses');
        $canStock        = $canPerm('view stock');
        $canReports      = $canPerm('view reports');
        $canUsers        = $canPerm(['view users', 'view roles']);
        $canInventory    = $canProducts || $canWarehouses || $canStock || $canPerm(['view assign-stock', 'view vehicles']);
        $canSales        = $canPos || $canBaqaya || $canCustomers || $canPurchases;

        $alertStyles = [
            'error'   => ['row' => 'bg-red-50/70',   'icon' => 'text-red-600'],
            'warning' => ['row' => 'bg-amber-50/60', 'icon' => 'text-amber-600'],
            'info'    => ['row' => 'bg-blue-50/70',  'icon' => 'text-blue-600'],
        ];

        $cashPct = $rangeTotal > 0 ? round(($rangeCash / $rangeTotal) * 100, 1) : 0;

        // Stock Donut Percentages
        $stockTotalSafe = max((float) $totalStockQty, 1);
        $whPct  = $totalStockQty > 0 ? min(100, max(0, (int) round(($warehouseQty / $stockTotalSafe) * 100))) : 0;
        $vehPct = $totalStockQty > 0 ? min(100, max(0, (int) round(($vehicleQty / $stockTotalSafe) * 100))) : 0;
        $alertItemsTotal = $lowStockCount + $outOfStockCount;
        $alertPct = $productCount > 0
            ? min(100, max(0, (int) round((max(0, $productCount - min($productCount, $alertItemsTotal)) / $productCount) * 100)))
            : 100;

        // SVG Donut Helper (r = 36 => circumference = 2 * pi * 36 = 226.195)
        $circ = 226.195;

        // Driver Performance Max for horizontal multi-segment progress bars
        $driverItems = $driverPerformance->items();
        $maxDriverSales = max(array_merge([1], array_map(fn ($r) => (float) $r->total_sales, $driverItems)));

        $debtorItems = $topDebtors->items();
        $maxDebtorDue = max(array_merge([1], array_map(fn ($r) => (float) $r->total_due, $debtorItems)));

        // Unified Recent Transactions Feed (combining Sales, Purchases, Expenses)
        $unifiedTx = collect();
        foreach ($recentSales->take(5) as $s) {
            $unifiedTx->push([
                'ts'     => optional($s->created_at)->timestamp ?? 0,
                'kind'   => 'sale',
                'title'  => 'Sale #' . ($s->invoice_no ?? $s->id) . ' — ' . ($s->customer->name ?? 'Walk-in'),
                'sub'    => (optional($s->created_at)->format('d M, h:i A') ?? '—') . ' · ' . ($s->driver?->name ? 'Driver: ' . $s->driver->name : 'Direct Sale'),
                'amount' => (float) $s->total_amount,
                'due'    => max(0, (float) $s->due_amount),
                'url'    => route('sales.show', $s),
            ]);
        }
        foreach ($recentPurchases->take(5) as $p) {
            $unifiedTx->push([
                'ts'     => optional($p->purchase_date ?? $p->created_at)->timestamp ?? 0,
                'kind'   => 'purchase',
                'title'  => 'Purchase — ' . ($p->supplier->name ?? 'Supplier'),
                'sub'    => (optional($p->purchase_date)->format('d M Y') ?? '—') . ($p->purchase_no ? ' · #' . $p->purchase_no : ''),
                'amount' => (float) $p->total_amount,
                'due'    => max(0, (float) $p->due_amount),
                'url'    => route('purchases.show', $p),
            ]);
        }
        foreach ($recentExpenses->take(5) as $e) {
            $unifiedTx->push([
                'ts'     => optional($e->expense_date ?? $e->created_at)->timestamp ?? 0,
                'kind'   => 'expense',
                'title'  => 'Expense — ' . ($e->title ?: $e->category_label),
                'sub'    => (optional($e->expense_date)->format('d M Y') ?? '—') . ' · ' . $e->category_label,
                'amount' => (float) $e->amount,
                'due'    => 0,
                'url'    => route('expenses.index'),
            ]);
        }
        $unifiedTx = $unifiedTx->sortByDesc('ts')->take(6)->values();

        // Active Tab Defaults (respect pagination query strings)
        $defaultTxTab = request()->has('sales_page')
            ? 'sales'
            : (request()->has('purchases_page')
                ? 'purchases'
                : (request()->has('expenses_page') ? 'expenses' : 'all'));
        $defaultPerfTab = request()->has('debtors_page') ? 'debtors' : 'drivers';

        // Quick Actions (Pill buttons matching reference)
        $quickActions = array_values(array_filter([
            $canPos      ? ['label' => '+ New Sale',    'url' => route('sales.create'),        'bg' => 'bg-[#E11D2E] shadow-md shadow-red-200']   : null,
            $canPurchases? ['label' => '+ Purchase',    'url' => route('purchases.index'),     'bg' => 'bg-[#00A651] shadow-md shadow-green-200'] : null,
            $canStock    ? ['label' => '+ Stock Entry', 'url' => route('stocks.index'),        'bg' => 'bg-[#0A2540] shadow-md shadow-slate-300'] : null,
            $canBaqaya   ? ['label' => 'Payments',      'url' => route('payments.index'),      'bg' => 'bg-[#FF8A00] shadow-md shadow-orange-200'] : null,
            $canReports  ? ['label' => 'Reports',       'url' => route('reports.daily.index'), 'bg' => 'bg-[#0A2540] shadow-md shadow-slate-300'] : null,
            $canUsers    ? ['label' => 'Accounts',      'url' => route('users.index'),         'bg' => 'bg-[#E11D2E] shadow-md shadow-red-200']   : null,
        ]));

        $flow = [
            'Setup' => array_values(array_filter([
                $canWarehouses ? ['n' => '01', 'c' => 'bg-[#0A2540]', 'title' => 'Warehouses', 'sub' => 'Open locations',    'url' => route('warehouses.index')] : null,
                $canProducts   ? ['n' => '02', 'c' => 'bg-[#00A651]', 'title' => 'Products',   'sub' => 'Open items',        'url' => route('products.index')]   : null,
                $canProducts   ? ['n' => '03', 'c' => 'bg-[#E11D2E]', 'title' => 'Categories', 'sub' => 'Organize catalog',  'url' => route('categories.index')] : null,
                $canProducts   ? ['n' => '04', 'c' => 'bg-[#123A62]', 'title' => 'Units',      'sub' => 'Retail & Wholesale','url' => route('units.index')]      : null,
                $canCustomers  ? ['n' => '05', 'c' => 'bg-[#E11D2E]', 'title' => 'Customers',  'sub' => 'Open accounts',     'url' => route('customers.index')]  : null,
            ])),
            'Transactions' => array_values(array_filter([
                $canPos       ? ['n' => '04', 'c' => 'bg-[#0A2540]', 'title' => 'Sales',     'sub' => 'Open sales',      'url' => route('sales.index')]        : null,
                $canBaqaya    ? ['n' => '05', 'c' => 'bg-[#E11D2E]', 'title' => 'Baqaya',    'sub' => 'Open udhaar',     'url' => route('baqaya.index')]       : null,
                $canBaqaya    ? ['n' => '06', 'c' => 'bg-[#00A651]', 'title' => 'Payments',  'sub' => 'Open payments',   'url' => route('payments.index')]     : null,
                $canReturns   ? ['n' => '07', 'c' => 'bg-red-600',   'title' => 'Returns',   'sub' => 'Open returns',    'url' => route('sale-returns.index')] : null,
                $canPurchases ? ['n' => '08', 'c' => 'bg-[#FF8A00]', 'title' => 'Suppliers', 'sub' => 'Open purchases',  'url' => route('suppliers.index')]    : null,
                $canPurchases ? ['n' => '11', 'c' => 'bg-[#0A2540]', 'title' => 'Purchases', 'sub' => 'Stock in',        'url' => route('purchases.index')]    : null,
                $canExpenses  ? ['n' => '12', 'c' => 'bg-[#E11D2E]', 'title' => 'Expenses',  'sub' => 'Operating costs', 'url' => route('expenses.index')]     : null,
            ])),
            'Reports' => array_values(array_filter([
                $canReports ? ['n' => '09', 'c' => 'bg-[#0A2540]', 'title' => 'Daily Roznamcha', 'sub' => 'Today closing',   'url' => route('reports.daily.index')] : null,
                $canReports ? ['n' => '10', 'c' => 'bg-slate-600', 'title' => 'Stock Reports',   'sub' => 'Monthly closing', 'url' => route('reports.stock.index')] : null,
                $canReports ? ['n' => '11', 'c' => 'bg-[#0A2540]', 'title' => 'Sales Reports',   'sub' => 'Open reports',    'url' => route('reports.sales.index')] : null,
            ])),
        ];

        $sysColors = [
            ['box' => 'bg-[#E11D2E] shadow-lg shadow-red-200',   'label' => 'text-red-100',    'value' => 'text-white'],
            ['box' => 'bg-[#0A2540] shadow-lg shadow-slate-300', 'label' => 'text-blue-200',   'value' => 'text-white'],
            ['box' => 'bg-[#00A651] shadow-lg shadow-green-200', 'label' => 'text-green-100',  'value' => 'text-white'],
            ['box' => 'bg-[#FF8A00] shadow-lg shadow-orange-200','label' => 'text-orange-100', 'value' => 'text-white'],
            ['box' => 'bg-[#0A2540] shadow-lg shadow-slate-300', 'label' => 'text-blue-200',   'value' => 'text-white'],
            ['box' => 'bg-[#00A651] shadow-lg shadow-green-200', 'label' => 'text-green-100',  'value' => 'text-white'],
        ];
    @endphp

    @php
        $admMobileAnalytics = request('tab') === 'analytics';
        $admMobileSubTab    = request('view') === 'parties' ? 'parties' : 'transactions';
    @endphp

    @if(!$admMobileAnalytics)
    {{-- ═════════════ ADMIN MOBILE HOME VIEW (< 1024px ONLY) ═════════════ --}}
    <div class="lg:hidden" x-data="adminMobileHome()" style="background: var(--theme-bg, #F1F5F9); min-height: calc(100vh - 4rem);">
        @if(session('success'))
            <div class="mx-3 mt-3 bg-green-50 border-l-4 border-[#00A651] text-green-800 px-3 py-2.5 rounded-xl font-semibold text-xs flex items-center justify-between gap-2 flex-wrap shadow-sm">
                <span>{{ session('success') }}</span>
                @if(session('print_payment_id'))
                    <a href="{{ route('payments.print', ['payment' => session('print_payment_id'), 'back' => url()->current()]) }}"
                       class="px-3 py-1 rounded-lg bg-[#0A2540] text-white font-black text-xs">Print Receipt →</a>
                @endif
            </div>
        @endif

        {{-- 1. Segmented Top Pills --}}
        <div class="adm-tabs-bar">
            <button type="button" @click="tab = 'transactions'" :class="tab === 'transactions' ? 'active' : ''" class="adm-tab-pill">
                Transaction Details
            </button>
            <button type="button" @click="tab = 'parties'" :class="tab === 'parties' ? 'active' : ''" class="adm-tab-pill">
                Party Details
            </button>
        </div>

        <div style="padding: 12px 14px 96px;" class="space-y-3">
            {{-- 2. Quick Links Card --}}
            <div class="adm-m-card p-4 border-t-2 border-t-[#0A2540]">
                <div class="flex items-center gap-2 mb-3">
                    <span class="w-1 h-4 rounded-full bg-[#E11D2E]"></span>
                    <span class="text-xs font-black uppercase tracking-wide text-[#0A2540]">Quick Links</span>
                </div>

                <div x-show="tab === 'transactions'" class="adm-quick-grid">
                    @if($canPos)
                        <a href="{{ route('sales.create') }}" class="adm-quick-item">
                            <span class="adm-quick-tray red">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            </span>
                            <span class="adm-quick-lbl">New Sale</span>
                        </a>
                        <a href="{{ route('sales.index') }}" class="adm-quick-item">
                            <span class="adm-quick-tray navy">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </span>
                            <span class="adm-quick-lbl">Sale Report</span>
                        </a>
                    @endif
                    @if($canBaqaya)
                        <button type="button" onclick="openReceivePaymentModal()" class="adm-quick-item">
                            <span class="adm-quick-tray green">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </span>
                            <span class="adm-quick-lbl">Receive Pay</span>
                        </button>
                    @endif
                    <a href="{{ route('dashboard', ['tab' => 'analytics']) }}" class="adm-quick-item">
                        <span class="adm-quick-tray navy">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/></svg>
                        </span>
                        <span class="adm-quick-lbl">Dashboard</span>
                    </a>
                </div>

                <div x-show="tab === 'parties'" style="display:none;" class="adm-quick-grid">
                    @if($canPos)
                        <a href="{{ route('sales.create') }}" class="adm-quick-item">
                            <span class="adm-quick-tray red">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            </span>
                            <span class="adm-quick-lbl">New Sale</span>
                        </a>
                    @endif
                    @if($canBaqaya)
                        <a href="{{ route('baqaya.index') }}" class="adm-quick-item">
                            <span class="adm-quick-tray navy">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </span>
                            <span class="adm-quick-lbl">Baqaya</span>
                        </a>
                        <a href="{{ route('payments.index') }}" class="adm-quick-item">
                            <span class="adm-quick-tray green">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                            </span>
                            <span class="adm-quick-lbl">Payments</span>
                        </a>
                    @endif
                    <a href="{{ route('customers.index') }}" class="adm-quick-item">
                        <span class="adm-quick-tray navy">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/></svg>
                        </span>
                        <span class="adm-quick-lbl">All Parties</span>
                    </a>
                </div>
            </div>

            {{-- 2.5 Compact 2x2 Summary KPI Boxes (JALIL TRADERS BRAND COLORS) --}}
            <div class="adm-kpi-grid">
                <div class="adm-kpi-box is-navy">
                    <div class="text-[10px] font-black uppercase tracking-wider text-blue-200">Today's Sales</div>
                    <div class="text-base font-black text-white tabular-nums mt-0.5">Rs. {{ number_format($todayTotal, 0) }}</div>
                    <div class="text-[10px] font-semibold text-blue-100 mt-0.5">{{ $todayCount }} {{ $todayCount === 1 ? 'bill' : 'bills' }}</div>
                </div>
                <div class="adm-kpi-box is-green">
                    <div class="text-[10px] font-black uppercase tracking-wider text-green-100">Cash Collected</div>
                    <div class="text-base font-black text-white tabular-nums mt-0.5">Rs. {{ number_format($todayCash, 0) }}</div>
                    <div class="text-[10px] font-semibold text-green-100 mt-0.5">Range: Rs. {{ $short($rangeCash) }}</div>
                </div>
                <div class="adm-kpi-box is-red">
                    <div class="text-[10px] font-black uppercase tracking-wider text-red-100">Total Receivables</div>
                    <div class="text-base font-black text-white tabular-nums mt-0.5">Rs. {{ number_format($totalReceivable, 0) }}</div>
                    <div class="text-[10px] font-semibold text-red-50 mt-0.5">Customer Baqaya</div>
                </div>
                <div class="adm-kpi-box is-slate">
                    <div class="text-[10px] font-black uppercase tracking-wider text-blue-200">Total Stock</div>
                    <div class="text-base font-black text-white tabular-nums mt-0.5">{{ number_format($totalStockQty, 0) }} <span class="text-[10px] font-bold text-blue-200">units</span></div>
                    <div class="text-[10px] font-bold mt-0.5" style="color:#4ADE80;">Low: {{ $lowStockCount }} · Out: {{ $outOfStockCount }}</div>
                </div>
            </div>

            {{-- 3. Search & Filter --}}
            <div class="adm-search-wrap">
                <div class="adm-search-box">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" x-model="search" :placeholder="tab === 'transactions' ? 'Search for a transaction' : 'Search any party'" class="adm-search-input">
                </div>
                <button type="button" @click="showFilterBar = !showFilterBar" class="adm-filter-btn" title="Filter">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                </button>
            </div>

            <div x-show="showFilterBar" style="display:none;" class="flex items-center gap-2 flex-wrap">
                <template x-if="tab === 'transactions'">
                    <div class="flex items-center gap-2 flex-wrap">
                        <button type="button" @click="filterMode = 'all'" :class="filterMode === 'all' ? 'is-navy' : ''" class="adm-chip-btn">All</button>
                        <button type="button" @click="filterMode = 'sale'" :class="filterMode === 'sale' ? 'is-navy' : ''" class="adm-chip-btn">Sales</button>
                        <button type="button" @click="filterMode = 'payment'" :class="filterMode === 'payment' ? 'is-green' : ''" class="adm-chip-btn">Payment-In</button>
                        <button type="button" @click="filterMode = 'due'" :class="filterMode === 'due' ? 'is-red' : ''" class="adm-chip-btn">Due Only</button>
                    </div>
                </template>
                <template x-if="tab === 'parties'">
                    <div class="flex items-center gap-2 flex-wrap">
                        <button type="button" @click="partyFilter = 'all'" :class="partyFilter === 'all' ? 'is-navy' : ''" class="adm-chip-btn">All</button>
                        <button type="button" @click="partyFilter = 'due'" :class="partyFilter === 'due' ? 'is-red' : ''" class="adm-chip-btn">You'll Get (Due)</button>
                        <button type="button" @click="partyFilter = 'settled'" :class="partyFilter === 'settled' ? 'is-green' : ''" class="adm-chip-btn">Settled (Rs. 0)</button>
                    </div>
                </template>
            </div>

            {{-- 4A. Transaction Cards --}}
            <div x-show="tab === 'transactions'" class="space-y-3">
                <template x-if="filteredTransactions.length === 0">
                    <div class="adm-m-card p-8 text-center text-sm font-bold text-slate-400">No transactions found</div>
                </template>
                <template x-for="txn in filteredTransactions" :key="txn.kind + '-' + txn.id">
                    <div class="adm-m-card p-4"
                         :style="txn.kind === 'payment' ? 'border-left: 4px solid #00A651;' : 'border-left: 4px solid #0A2540;'">
                        <div class="flex items-start justify-between gap-2">
                            <a :href="txn.view_url" class="text-sm font-extrabold text-[#0A2540] truncate" x-text="txn.customer_name"></a>
                            <div class="text-right shrink-0">
                                <div class="text-[11px] font-bold text-slate-400" x-text="'#' + txn.ref"></div>
                                <div class="text-[11px] font-semibold text-slate-400" x-text="txn.date_display"></div>
                            </div>
                        </div>
                        <div class="mt-1.5">
                            <span :class="txn.kind === 'payment' ? 'adm-badge-pay' : 'adm-badge-sale'" x-text="txn.badge"></span>
                        </div>
                        <div class="mt-3 flex items-end justify-between gap-2">
                            <div class="flex items-center gap-6">
                                <div>
                                    <div class="text-[11px] font-semibold text-slate-400">Total</div>
                                    <div class="text-sm font-black text-[#0A2540] tabular-nums" x-text="'Rs. ' + formatMoney(txn.total)"></div>
                                </div>
                                <div>
                                    <div class="text-[11px] font-semibold text-slate-400" x-text="txn.secondary_lbl"></div>
                                    <div class="text-sm font-black tabular-nums" :style="txn.kind === 'sale' && txn.balance > 0 ? 'color:#E11D2E' : 'color:#0A2540'" x-text="'Rs. ' + formatMoney(txn.balance)"></div>
                                </div>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <a :href="txn.print_url" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-[#0A2540]">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                </a>
                                <button type="button" @click="shareTxn(txn)" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:bg-green-50 hover:text-[#00A651]">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                </button>
                                <button type="button" @click="selectedTxn = txn" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-[#0A2540]">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 5v.01M12 12v.01M12 19v.01"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- 4B. Party Details List --}}
            <div x-show="tab === 'parties'" style="display:none;">
                <div class="adm-m-card overflow-hidden divide-y divide-slate-100">
                    <template x-if="filteredParties.length === 0">
                        <div class="p-8 text-center text-sm font-bold text-slate-400">No parties found</div>
                    </template>
                    <template x-for="party in filteredParties" :key="'ap-' + party.id">
                        <button type="button" @click="selectedParty = party" class="w-full px-4 py-3.5 flex items-center justify-between gap-3 text-left hover:bg-slate-50">
                            <div class="min-w-0">
                                <div class="text-sm font-extrabold text-[#0A2540] truncate" x-text="party.name"></div>
                                <div class="text-[11px] font-medium text-slate-400 mt-0.5" x-show="party.last_date || party.phone" x-text="party.last_date ? party.last_date : party.phone"></div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-sm font-black tabular-nums" :style="party.due > 0 ? 'color:#0A2540' : 'color:#64748b'" x-text="'Rs. ' + formatWhole(party.due)"></div>
                                <div x-show="party.due > 0" class="text-[11px] font-semibold text-slate-500 mt-0.5">You'll Get</div>
                            </div>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        {{-- Floating Red Pill CTA --}}
        @if($canPos)
            <a x-show="tab === 'transactions'" href="{{ route('sales.create') }}" class="adm-fab">
                <span>+ Add New Sale (POS)</span>
            </a>
        @endif
        <button x-show="tab === 'parties'" style="display:none;" type="button" @click="addPartyModal = true" class="adm-fab">
            <span>+ Add New Party</span>
        </button>

        {{-- Party Action Sheet --}}
        <div x-show="selectedParty" style="display:none;" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm flex items-end justify-center" @click.self="selectedParty = null">
            <div class="adm-modal-sheet space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <div class="text-base font-black text-[#0A2540]" x-text="selectedParty?.name"></div>
                        <div class="text-xs text-slate-500" x-text="selectedParty?.phone || 'No phone'"></div>
                    </div>
                    <button type="button" @click="selectedParty = null" class="w-8 h-8 rounded-full bg-slate-100 font-black">✕</button>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-100 flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-600">Party Balance</span>
                    <span class="text-lg font-black tabular-nums" :style="(selectedParty?.due || 0) > 0 ? 'color:#E11D2E' : 'color:#00A651'" x-text="'Rs. ' + formatMoney(selectedParty?.due || 0)"></span>
                </div>
                @if($canPos)
                    <a :href="selectedParty?.pos_url" class="block w-full py-3 rounded-xl bg-[#E11D2E] text-white font-black text-sm text-center">+ New Sale</a>
                @endif
                @if($canBaqaya)
                    <button type="button" @click="let p = selectedParty; selectedParty = null; openReceivePaymentModal({ customerId: p.id, customerName: p.name, dueAmount: p.due })" class="w-full py-3 rounded-xl bg-[#00A651] text-white font-black text-sm">+ Receive Payment</button>
                @endif
                <a :href="selectedParty?.ledger_url" class="block w-full py-3 rounded-xl bg-[#0A2540] text-white font-bold text-sm text-center">View Ledger</a>
            </div>
        </div>

        {{-- Transaction Action Sheet --}}
        <div x-show="selectedTxn" style="display:none;" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm flex items-end justify-center" @click.self="selectedTxn = null">
            <div class="adm-modal-sheet space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <div class="text-base font-black text-[#0A2540]" x-text="selectedTxn?.customer_name"></div>
                        <div class="text-xs text-slate-500" x-text="'#' + (selectedTxn?.ref || '') + ' · ' + (selectedTxn?.date_display || '')"></div>
                    </div>
                    <button type="button" @click="selectedTxn = null" class="w-8 h-8 rounded-full bg-slate-100 font-black">✕</button>
                </div>
                <a :href="selectedTxn?.view_url" class="block w-full py-3 rounded-xl bg-[#0A2540] text-white font-bold text-sm text-center">View Full Details</a>
                <a :href="selectedTxn?.print_url" class="block w-full py-3 rounded-xl bg-slate-100 text-[#0A2540] font-bold text-sm text-center">Print Receipt</a>
                <template x-if="selectedTxn && selectedTxn.kind === 'sale' && selectedTxn.balance > 0 && selectedTxn.customer_id">
                    <button type="button" @click="let t = selectedTxn; selectedTxn = null; openReceivePaymentModal({ customerId: t.customer_id, customerName: t.customer_name, dueAmount: t.balance })" class="w-full py-3 rounded-xl bg-[#00A651] text-white font-black text-sm">+ Receive Payment</button>
                </template>
            </div>
        </div>

        {{-- Add New Party Modal --}}
        <div x-show="addPartyModal" style="display:none;" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-end justify-center" @click.self="addPartyModal = false">
            <div class="adm-modal-sheet space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-black text-[#0A2540]">Add New Party</h3>
                    <button type="button" @click="addPartyModal = false" class="w-8 h-8 rounded-full bg-slate-100 font-black">✕</button>
                </div>
                <div x-show="partyError" class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs font-bold text-[#E11D2E]" x-text="partyError"></div>
                <form @submit.prevent="submitNewParty" class="space-y-3">
                    <input type="text" x-model="newParty.name" required placeholder="Party / Customer Name *" class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#0A2540] outline-none text-sm font-bold">
                    <input type="text" x-model="newParty.phone" placeholder="Phone / WhatsApp" class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#0A2540] outline-none text-sm font-bold">
                    <select x-model="newParty.type" class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#0A2540] outline-none text-sm font-bold bg-white">
                        <option value="retail">Retail</option>
                        <option value="wholesale">Wholesale</option>
                    </select>
                    <button type="submit" :disabled="savingParty" class="w-full py-3 rounded-xl bg-[#E11D2E] text-white font-black text-sm">
                        <span x-show="!savingParty">Save Party</span>
                        <span x-show="savingParty">Saving...</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endif

    <div class="{{ $admMobileAnalytics ? 'p-3.5 sm:p-5 lg:-m-6 lg:p-6' : 'hidden lg:block lg:-m-6 lg:p-6' }} space-y-4 sm:space-y-5 bg-[#F1F5F9] rounded-xl">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-xl font-semibold text-sm flex items-center justify-between gap-3 flex-wrap shadow-sm">
                <span>{{ session('success') }}</span>
                @if(session('print_payment_id'))
                    <a href="{{ route('payments.print', ['payment' => session('print_payment_id'), 'back' => url()->current()]) }}"
                       class="px-3.5 py-1.5 rounded-lg bg-[#0A2540] hover:bg-[#123A62] text-white font-black text-xs transition">
                        Print Receipt →
                    </a>
                @endif
            </div>
        @endif

        {{-- ═════════════ DATE FILTER & HEALTH ALERTS ═════════════ --}}
        <div class="jt-card overflow-hidden">
            <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#E11D2E] shrink-0"></span>
                    <div class="text-xs sm:text-sm font-bold text-[#0A2540]">
                        Period: <span class="text-[#E11D2E] font-black">{{ $rangeLabel }}</span>
                    </div>
                </div>

                <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2 flex-wrap">
                    <label class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">From</label>
                    <input type="date" name="from" value="{{ $from->toDateString() }}" onchange="this.form.submit()"
                           class="text-xs font-semibold border border-slate-200 bg-slate-50 text-[#0A2540] rounded-lg px-2.5 py-1.5 focus:bg-white focus:border-[#E11D2E] focus:ring-[#E11D2E]">
                    <label class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">To</label>
                    <input type="date" name="to" value="{{ $to->toDateString() }}" onchange="this.form.submit()"
                           class="text-xs font-semibold border border-slate-200 bg-slate-50 text-[#0A2540] rounded-lg px-2.5 py-1.5 focus:bg-white focus:border-[#E11D2E] focus:ring-[#E11D2E]">

                    @foreach(['today' => 'Today', 'week' => 'Week', 'month' => 'Month'] as $key => $presetLabel)
                        <a href="{{ route('dashboard', ['range' => $key]) }}"
                           class="px-3 py-1.5 rounded-full text-xs font-bold border transition {{ $preset === $key ? 'bg-[#E11D2E] text-white border-[#E11D2E] shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-red-50 hover:border-[#E11D2E]' }}">
                            {{ $presetLabel }}
                        </a>
                    @endforeach
                </form>
            </div>

            @if($isAdmin && count($healthAlerts) > 0)
                <div class="border-t border-slate-100 divide-y divide-slate-100">
                    @foreach($healthAlerts as $alert)
                        @php $st = $alertStyles[$alert['type'] ?? 'warning'] ?? $alertStyles['warning']; @endphp
                        <div class="px-5 py-2.5 flex items-start gap-3 {{ $st['row'] }}">
                            <svg class="w-4 h-4 shrink-0 mt-0.5 {{ $st['icon'] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <div class="flex-1 min-w-0">
                                <span class="font-black text-xs text-[#0A2540]">{{ $alert['title'] }}:</span>
                                <span class="text-xs text-gray-600 ml-1">{{ $alert['message'] }}</span>
                            </div>
                            <a href="{{ $alert['url'] }}" class="text-xs font-black underline whitespace-nowrap text-[#E11D2E]">{{ $alert['label'] }} →</a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- ═════════════ ROW 1: 4 COMPACT CENTERED HERO BOXES ═════════════ --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            {{-- Box 1: Total Sales (NAVY) --}}
            <div class="jt-hero-card bg-[#0A2540] p-3.5 sm:p-5 shadow-lg shadow-slate-300 text-center flex flex-col items-center justify-center">
                <div class="mb-1">
                    <svg class="w-6 h-6 sm:w-7 sm:h-7 text-blue-200 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                    </svg>
                </div>
                <div class="text-[11px] sm:text-xs font-semibold text-blue-100 tracking-wide">Total Sales</div>
                <div class="text-base sm:text-2xl font-black text-white tabular-nums mt-1 leading-tight">
                    PKR {{ number_format($rangeTotal, 0) }}
                </div>
                <div class="mt-1 text-[10px] sm:text-[11px] font-semibold text-blue-200 flex items-center justify-center gap-1 flex-wrap">
                    <span>↗ {{ $rangeCount }} sales</span>
                    @if($monthGrowth !== null)
                        <span class="{{ $monthGrowth >= 0 ? 'text-[#00E07A]' : 'text-red-300' }} font-bold">
                            · {{ $monthGrowth >= 0 ? '+' : '' }}{{ number_format($monthGrowth, 1) }}% vs {{ $lastMonthLabel }}
                        </span>
                    @endif
                </div>
            </div>

            {{-- Box 2: Cash Sales (GREEN) --}}
            <div class="jt-hero-card bg-[#00A651] p-3.5 sm:p-5 shadow-lg shadow-green-200 text-center flex flex-col items-center justify-center">
                <div class="mb-1">
                    <svg class="w-6 h-6 sm:w-7 sm:h-7 text-green-100 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
                <div class="text-[11px] sm:text-xs font-semibold text-green-100 tracking-wide">Cash Collected</div>
                <div class="text-base sm:text-2xl font-black text-white tabular-nums mt-1 leading-tight">
                    PKR {{ number_format($rangeCash, 0) }}
                </div>
                <div class="mt-1 text-[10px] sm:text-[11px] font-semibold text-green-100">
                    ↗ {{ $cashPct }}% collected
                </div>
            </div>

            {{-- Box 3: Credit Sales (RED) --}}
            <div class="jt-hero-card bg-[#E11D2E] p-3.5 sm:p-5 shadow-lg shadow-red-200 text-center flex flex-col items-center justify-center">
                <div class="mb-1">
                    <svg class="w-6 h-6 sm:w-7 sm:h-7 text-red-100 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                    </svg>
                </div>
                <div class="text-[11px] sm:text-xs font-semibold text-red-100 tracking-wide">Credit Sales</div>
                <div class="text-base sm:text-2xl font-black text-white tabular-nums mt-1 leading-tight">
                    PKR {{ number_format($rangeCredit, 0) }}
                </div>
                <div class="mt-1 text-[10px] sm:text-[11px] font-semibold text-red-100">
                    Unpaid in period
                </div>
            </div>

            {{-- Box 4: Receivables (WHITE) --}}
            <div class="jt-hero-card bg-white border border-slate-200 p-3.5 sm:p-5 shadow-md text-center flex flex-col items-center justify-center">
                <div class="mb-1">
                    <svg class="w-6 h-6 sm:w-7 sm:h-7 text-[#00A651] mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="text-[11px] sm:text-xs font-semibold text-slate-600 tracking-wide">Total Receivables</div>
                <div class="text-base sm:text-2xl font-black text-[#0A2540] tabular-nums mt-1 leading-tight">
                    PKR {{ number_format($totalReceivable, 0) }}
                </div>
                <div class="mt-1 text-[10px] sm:text-[11px] font-bold text-[#00A651]">
                    ↗ Outstanding total
                </div>
            </div>
        </div>

        {{-- ═════════════ ROW 2: PURCHASES & EXPENSES HERO BOXES (COMPACT) ═════════════ --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            {{-- Purchases Box (NAVY HERO STYLE) --}}
            <div class="jt-hero-card relative overflow-hidden bg-[#0A2540] p-4 sm:p-5 shadow-lg shadow-slate-300 text-white">
                <div class="flex items-start justify-between gap-3">
                    <span class="text-[11px] font-bold uppercase tracking-widest text-blue-200">{{ $rangePurchaseCount }} Purchases</span>
                    <a href="{{ route('purchases.index') }}" class="text-[11px] font-bold text-white bg-white/15 hover:bg-white/30 px-3 py-1 rounded-full transition">View All →</a>
                </div>

                <div class="text-center mt-1 mb-4">
                    <svg class="w-7 h-7 text-blue-200 mx-auto mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <div class="text-xs sm:text-sm font-semibold text-blue-100 tracking-wide">Total Purchases</div>
                    <div class="text-2xl sm:text-3xl font-black text-white tabular-nums mt-1 leading-tight">
                        PKR {{ number_format($rangePurchaseTotal, 0) }}
                    </div>
                    <div class="text-[11px] font-semibold text-blue-200 mt-1">Selected period: {{ $rangeLabel }}</div>
                </div>

                <div class="grid grid-cols-3 gap-2 sm:gap-2.5">
                    <div class="jt-glass-stat px-2 py-2 sm:px-3 sm:py-2.5 text-center">
                        <div class="text-[9px] sm:text-[10px] font-bold uppercase tracking-wider text-blue-200">Paid</div>
                        <div class="text-xs sm:text-base font-black text-white tabular-nums mt-0.5 truncate">Rs. {{ number_format($rangePurchasePaid, 0) }}</div>
                    </div>
                    <div class="jt-glass-stat px-2 py-2 sm:px-3 sm:py-2.5 text-center">
                        <div class="text-[9px] sm:text-[10px] font-bold uppercase tracking-wider text-blue-200">MTD Total</div>
                        <div class="text-xs sm:text-base font-black text-white tabular-nums mt-0.5 truncate">Rs. {{ number_format($monthPurchaseTotal, 0) }}</div>
                    </div>
                    <div class="jt-glass-stat px-2 py-2 sm:px-3 sm:py-2.5 text-center">
                        <div class="text-[9px] sm:text-[10px] font-bold uppercase tracking-wider text-red-100">Payables</div>
                        <div class="text-xs sm:text-base font-black text-red-300 tabular-nums mt-0.5 truncate">Rs. {{ number_format($totalPayable, 0) }}</div>
                    </div>
                </div>
            </div>

            {{-- Expenses Box (RED HERO STYLE) --}}
            <div class="jt-hero-card relative overflow-hidden bg-[#E11D2E] p-4 sm:p-5 shadow-lg shadow-red-200 text-white">
                <div class="flex items-start justify-between gap-3">
                    <span class="text-[11px] font-bold uppercase tracking-widest text-red-100">{{ $rangeExpenseCount }} Expenses</span>
                    <a href="{{ route('expenses.index') }}" class="text-[11px] font-bold text-white bg-white/20 hover:bg-white/30 px-3 py-1 rounded-full transition">View All →</a>
                </div>

                <div class="text-center mt-1 mb-4">
                    <svg class="w-7 h-7 text-red-100 mx-auto mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/>
                    </svg>
                    <div class="text-xs sm:text-sm font-semibold text-red-100 tracking-wide">Total Expenses</div>
                    <div class="text-2xl sm:text-3xl font-black text-white tabular-nums mt-1 leading-tight">
                        PKR {{ number_format($rangeExpenseTotal, 0) }}
                    </div>
                    <div class="text-[11px] font-semibold text-red-100 mt-1">Selected period: {{ $rangeLabel }}</div>
                </div>

                <div class="grid grid-cols-3 gap-2 sm:gap-2.5">
                    <div class="jt-glass-stat px-2 py-2 sm:px-3 sm:py-2.5 text-center">
                        <div class="text-[9px] sm:text-[10px] font-bold uppercase tracking-wider text-red-100">MTD Exp.</div>
                        <div class="text-xs sm:text-base font-black text-white tabular-nums mt-0.5 truncate">Rs. {{ number_format($monthExpenseTotal, 0) }}</div>
                    </div>
                    <div class="jt-glass-stat px-2 py-2 sm:px-3 sm:py-2.5 text-center">
                        <div class="text-[9px] sm:text-[10px] font-bold uppercase tracking-wider text-red-100">Gross Profit</div>
                        <div class="text-xs sm:text-base font-black text-white tabular-nums mt-0.5 truncate">Rs. {{ number_format($rangeGrossProfit, 0) }}</div>
                    </div>
                    <div class="jt-glass-stat px-2 py-2 sm:px-3 sm:py-2.5 text-center">
                        <div class="text-[9px] sm:text-[10px] font-bold uppercase tracking-wider text-red-100">Net Profit</div>
                        <div class="text-xs sm:text-base font-black {{ $rangeNetProfit >= 0 ? 'text-green-300' : 'text-white' }} tabular-nums mt-0.5 truncate">Rs. {{ number_format($rangeNetProfit, 0) }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═════════════ SHOP ORDERS CARDS ═════════════ --}}
        @if($shopOrders)
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <h3 class="text-base sm:text-lg font-black text-[#0A2540]">🧾 Shop Orders</h3>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('shop-orders.index') }}" class="text-[11px] font-bold text-[#0A2540] bg-white border border-slate-200 hover:border-[#0A2540] px-3 py-1 rounded-full transition">Live Board →</a>
                        <a href="{{ route('shop-orders.reports') }}" class="text-[11px] font-bold text-white bg-[#00A651] hover:bg-[#007A3D] px-3 py-1 rounded-full transition">📊 Reports →</a>
                    </div>
                </div>
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    {{-- Naye Orders (RED) --}}
                    <a href="{{ route('shop-orders.index', ['status' => 'pending']) }}" class="jt-hero-card bg-[#E11D2E] p-3.5 sm:p-5 shadow-lg shadow-red-200 text-center flex flex-col items-center justify-center">
                        <div class="mb-1">
                            <svg class="w-6 h-6 sm:w-7 sm:h-7 text-red-100 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                        </div>
                        <div class="text-[11px] sm:text-xs font-semibold text-red-100 tracking-wide">Naye Orders</div>
                        <div class="text-base sm:text-2xl font-black text-white tabular-nums mt-1 leading-tight">{{ number_format($shopOrders['pending']) }}</div>
                        <div class="mt-1 text-[10px] sm:text-[11px] font-semibold text-red-100">
                            {{ $shopOrders['pending'] > 0 ? 'Action chahiye — confirm karein' : 'Sab orders confirm hain' }}
                        </div>
                    </a>

                    {{-- Aaj ke Orders (NAVY) --}}
                    <a href="{{ route('shop-orders.index', ['date' => 'today']) }}" class="jt-hero-card bg-[#0A2540] p-3.5 sm:p-5 shadow-lg shadow-slate-300 text-center flex flex-col items-center justify-center">
                        <div class="mb-1">
                            <svg class="w-6 h-6 sm:w-7 sm:h-7 text-blue-200 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                        </div>
                        <div class="text-[11px] sm:text-xs font-semibold text-blue-100 tracking-wide">Aaj ke Orders</div>
                        <div class="text-base sm:text-2xl font-black text-white tabular-nums mt-1 leading-tight">PKR {{ number_format($shopOrders['todayValue'], 0) }}</div>
                        <div class="mt-1 text-[10px] sm:text-[11px] font-semibold text-blue-200">↗ {{ number_format($shopOrders['todayCount']) }} orders aaj</div>
                    </a>

                    {{-- Dispatch / Raste Mein (AMBER) --}}
                    <a href="{{ route('shop-orders.index', ['status' => 'dispatched']) }}" class="jt-hero-card bg-amber-500 p-3.5 sm:p-5 shadow-lg shadow-amber-200 text-center flex flex-col items-center justify-center">
                        <div class="mb-1">
                            <svg class="w-6 h-6 sm:w-7 sm:h-7 text-amber-100 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0"/>
                            </svg>
                        </div>
                        <div class="text-[11px] sm:text-xs font-semibold text-amber-100 tracking-wide">Dispatch / Raste Mein</div>
                        <div class="text-base sm:text-2xl font-black text-white tabular-nums mt-1 leading-tight">{{ number_format($shopOrders['dispatched']) }}</div>
                        <div class="mt-1 text-[10px] sm:text-[11px] font-semibold text-amber-100">Maal raste mein hai</div>
                    </a>

                    {{-- Is Mahine Orders ki Value (GREEN) --}}
                    <a href="{{ route('shop-orders.reports') }}" class="jt-hero-card bg-[#00A651] p-3.5 sm:p-5 shadow-lg shadow-green-200 text-center flex flex-col items-center justify-center">
                        <div class="mb-1">
                            <svg class="w-6 h-6 sm:w-7 sm:h-7 text-green-100 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                            </svg>
                        </div>
                        <div class="text-[11px] sm:text-xs font-semibold text-green-100 tracking-wide">Is Mahine Orders ki Value</div>
                        <div class="text-base sm:text-2xl font-black text-white tabular-nums mt-1 leading-tight">PKR {{ number_format($shopOrders['monthValue'], 0) }}</div>
                        <div class="mt-1 text-[10px] sm:text-[11px] font-semibold text-green-100">Delivered: PKR {{ number_format($shopOrders['monthDeliveredValue'], 0) }}</div>
                    </a>
                </div>
            </div>
        @endif

        {{-- ═════════════ ROW 3: MAIN IMAGE-STYLE 2-COLUMN DASHBOARD ═════════════ --}}
        <div class="jt-split-grid">

            {{-- ─── LEFT COLUMN (Sales Overview + Driver & Debtor Performance) ─── --}}
            <div class="space-y-5">

                {{-- 1. SALES OVERVIEW (Multi-color Rounded Bars + Trend toggle) --}}
                <div class="jt-card p-5 sm:p-6" x-data="{ tab: 'bars' }">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                        <div>
                            <h3 class="text-lg font-black text-[#0A2540]">Sales Overview</h3>
                            <p class="text-xs text-slate-500 font-medium">Daily sales, cash collected &amp; credit due</p>
                        </div>

                        <div class="flex items-center gap-4 flex-wrap">
                            {{-- Dot Legend matching image --}}
                            <div class="flex items-center gap-3 text-xs font-bold text-[#0A2540]">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#0A2540] inline-block"></span>Sales
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#00A651] inline-block"></span>Collected
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#E11D2E] inline-block"></span>Due
                                </span>
                            </div>

                            <div class="flex gap-1 bg-slate-100 p-1 rounded-full">
                                <button type="button" @click="tab = 'bars'"
                                        :class="tab === 'bars' ? 'bg-[#0A2540] text-white shadow-sm' : 'text-slate-600 hover:text-[#0A2540]'"
                                        class="px-3 py-1 rounded-full text-[11px] font-bold transition">Bars</button>
                                <button type="button" @click="tab = 'trend'"
                                        :class="tab === 'trend' ? 'bg-[#0A2540] text-white shadow-sm' : 'text-slate-600 hover:text-[#0A2540]'"
                                        class="px-3 py-1 rounded-full text-[11px] font-bold transition">Trend</button>
                            </div>
                        </div>
                    </div>

                    {{-- Multi-color Rounded-Top Bar View (Image Style) --}}
                    <div x-show="tab === 'bars'">
                        <div class="flex items-end gap-2 sm:gap-4 h-48 border-b border-slate-200 px-1 sm:px-3 pt-4">
                            @foreach($trend as $i => $p)
                                @php
                                    $saleVal = (float) $p['sales'];
                                    $paidVal = min($saleVal, (float) $p['paid']);
                                    $dueVal  = max(0, $saleVal - $paidVal);
                                    $totalH  = $saleVal > 0 ? max(6, round(($saleVal / $max) * 92, 1)) : 3;
                                    $dueShare  = $saleVal > 0 ? round(($dueVal / $saleVal) * 100, 1) : 0;
                                    $paidShare = max(0, 100 - $dueShare);
                                    $baseHex = $barHexColors[$i % count($barHexColors)];
                                @endphp
                                <div class="flex-1 min-w-0 h-full flex flex-col justify-end items-center group"
                                     title="{{ $p['date'] }} — Sales: PKR {{ number_format($saleVal, 0) }} | Collected: PKR {{ number_format($paidVal, 0) }} | Due: PKR {{ number_format($dueVal, 0) }}">
                                    @if($n <= 10)
                                        <div class="text-[10px] font-bold text-slate-500 tabular-nums mb-1">{{ $saleVal > 0 ? $short($saleVal) : '0' }}</div>
                                    @endif
                                    <div class="w-full rounded-t-lg overflow-hidden flex flex-col justify-end transition-opacity"
                                         style="height: {{ $totalH }}%; max-width: 44px;">
                                        @if($saleVal > 0)
                                            @if($dueShare > 0)
                                                <div style="height: {{ $dueShare }}%; background: #E11D2E;"></div>
                                            @endif
                                            @if($paidShare > 0)
                                                <div style="height: {{ $paidShare }}%; background: {{ $dueShare > 0 ? '#00A651' : $baseHex }};"></div>
                                            @endif
                                        @else
                                            <div class="w-full h-full bg-gray-200 rounded-t-lg"></div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="flex gap-2 sm:gap-4 mt-2.5 px-1 sm:px-3">
                            @foreach($trend as $i => $p)
                                <div class="flex-1 min-w-0 text-[11px] font-semibold text-slate-500 text-center truncate">
                                    {{ $i % $xStep === 0 ? $p['date'] : '' }}
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- SVG Trend Line View --}}
                    <div x-show="tab === 'trend'" style="display:none">
                        <svg viewBox="0 0 {{ $W }} {{ $H }}" class="w-full h-auto" role="img" aria-label="Sales and collections trend">
                            @for($g = 0; $g <= 4; $g++)
                                @php $gy = $H - $pb - ($g / 4) * ($H - $pt - $pb); @endphp
                                <line x1="{{ $pl }}" x2="{{ $W - $pr }}" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#e2e8f0" stroke-width="1"/>
                                <text x="{{ $pl - 6 }}" y="{{ $gy + 3 }}" text-anchor="end" font-size="10" fill="#94a3b8">{{ $short($max * $g / 4) }}</text>
                            @endfor
                            <polygon points="{{ $areaPts }}" fill="#0A2540" fill-opacity="0.06"/>
                            <polyline points="{{ implode(' ', $salesPts) }}" fill="none" stroke="#0A2540" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"/>
                            <polyline points="{{ implode(' ', $paidPts) }}" fill="none" stroke="#00A651" stroke-width="2.5" stroke-dasharray="5 3" stroke-linejoin="round" stroke-linecap="round"/>
                            @foreach($trend as $i => $p)
                                <circle cx="{{ round($xs($i), 1) }}" cy="{{ round($ys($p['sales']), 1) }}" r="4" fill="#E11D2E" stroke="white" stroke-width="1.5">
                                    <title>{{ $p['date'] }} — Sales PKR {{ number_format($p['sales'], 0) }} · Collected PKR {{ number_format($p['paid'], 0) }}</title>
                                </circle>
                                @if($i % $xStep === 0)
                                    <text x="{{ round($xs($i), 1) }}" y="{{ $H - 8 }}" text-anchor="middle" font-size="10" fill="#64748b">{{ $p['date'] }}</text>
                                @endif
                            @endforeach
                        </svg>
                    </div>
                </div>

                {{-- 2. DRIVER & RECEIVABLES PERFORMANCE (Horizontal Segmented Progress Bars — Branch Performance Style) --}}
                <div class="jt-card p-5 sm:p-6" x-data="{ tab: '{{ $defaultPerfTab }}' }">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                        <div>
                            <h3 class="text-lg font-black text-[#0A2540]">Performance &amp; Receivables</h3>
                            <p class="text-xs text-slate-500 font-medium">Collected vs due breakdown ({{ $rangeLabel }})</p>
                        </div>

                        <div class="flex gap-1 bg-slate-100 p-1 rounded-full">
                            <button type="button" @click="tab = 'drivers'"
                                    :class="tab === 'drivers' ? 'bg-[#0A2540] text-white shadow-sm' : 'text-slate-600 hover:text-[#0A2540]'"
                                    class="px-3 py-1 rounded-full text-[11px] font-bold transition">Drivers</button>
                            <button type="button" @click="tab = 'debtors'"
                                    :class="tab === 'debtors' ? 'bg-[#E11D2E] text-white shadow-sm' : 'text-slate-600 hover:text-[#0A2540]'"
                                    class="px-3 py-1 rounded-full text-[11px] font-bold transition">Top Debtors</button>
                            <button type="button" @click="tab = 'chart'"
                                    :class="tab === 'chart' ? 'bg-[#00A651] text-white shadow-sm' : 'text-slate-600 hover:text-[#0A2540]'"
                                    class="px-3 py-1 rounded-full text-[11px] font-bold transition">Due Chart</button>
                        </div>
                    </div>

                    {{-- Drivers Horizontal Multi-Segment Progress Bars --}}
                    <div x-show="tab === 'drivers'" class="space-y-4">
                        @forelse($driverPerformance as $idx => $row)
                            @php
                                $dTotal = max(0, (float) $row->total_sales);
                                $dDue   = max(0, min($dTotal, (float) $row->total_due));
                                $dPaid  = max(0, $dTotal - $dDue);
                                $barTotalPct = max(8, round(($dTotal / $maxDriverSales) * 100, 1));
                                $paidPartPct = $dTotal > 0 ? round(($dPaid / $dTotal) * $barTotalPct, 1) : 0;
                                $duePartPct  = max(0, round($barTotalPct - $paidPartPct, 1));
                                $leadColor   = ['#0A2540', '#00A651', '#0A2540', '#00A651', '#0A2540'][$idx % 5];
                            @endphp
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="text-sm font-bold text-[#0A2540] truncate">{{ $row->driver->name ?? 'Unknown' }}</span>
                                        <span class="text-[10px] font-bold bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full whitespace-nowrap">
                                            {{ $row->sales_count }} sales
                                        </span>
                                    </div>
                                    <div class="text-sm font-black text-[#0A2540] tabular-nums whitespace-nowrap">
                                        Rs. {{ $short($dTotal) }}
                                        @if($dDue > 0)
                                            <span class="text-[10px] font-bold text-[#E11D2E] ml-1">(Due {{ $short($dDue) }})</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="w-full h-3.5 bg-slate-100 rounded-full overflow-hidden flex">
                                    @if($paidPartPct > 0)
                                        <div class="h-full" style="width: {{ $paidPartPct }}%; background: {{ $leadColor }};"></div>
                                    @endif
                                    @if($duePartPct > 0)
                                        <div class="h-full" style="width: {{ $duePartPct }}%; background: #E11D2E;"></div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="py-10 text-center text-xs font-bold text-gray-400 uppercase tracking-widest">
                                No driver sales in this range
                            </div>
                        @endforelse

                        @if($driverPerformance->hasPages())
                            <div class="pt-3 border-t border-slate-100">{{ $driverPerformance->links() }}</div>
                        @endif
                    </div>

                    {{-- Top Debtors Horizontal Bars --}}
                    <div x-show="tab === 'debtors'" style="display:none" class="space-y-4">
                        @forelse($topDebtors as $idx => $row)
                            @php
                                $dueVal = max(0, (float) $row->total_due);
                                $duePct = max(8, round(($dueVal / $maxDebtorDue) * 100, 1));
                                $barCol = ['#E11D2E', '#0A2540', '#FF8A00', '#E11D2E', '#0A2540'][$idx % 5];
                            @endphp
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <span class="text-sm font-bold text-[#0A2540] truncate">{{ $row->customer->name ?? 'Unknown' }}</span>
                                    <span class="text-sm font-black text-[#E11D2E] tabular-nums whitespace-nowrap">PKR {{ number_format($dueVal, 0) }}</span>
                                </div>
                                <div class="w-full h-3.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full" style="width: {{ $duePct }}%; background: {{ $barCol }};"></div>
                                </div>
                            </div>
                        @empty
                            <div class="py-10 text-center text-xs font-bold text-gray-400 uppercase tracking-widest">
                                No outstanding customer balances
                            </div>
                        @endforelse

                        @if($topDebtors->hasPages())
                            <div class="pt-3 border-t border-slate-100">{{ $topDebtors->links() }}</div>
                        @endif
                    </div>

                    {{-- Receivables Bar Chart (Customer Wise / Driver Wise) --}}
                    <div x-show="tab === 'chart'" style="display:none" x-data="{ sub: 'customers' }">
                        <div class="flex gap-1.5 mb-4">
                            <button type="button" @click="sub = 'customers'"
                                    :class="sub === 'customers' ? 'bg-[#E11D2E] text-white' : 'bg-slate-100 text-[#0A2540]'"
                                    class="px-3 py-1 rounded-full text-[11px] font-bold transition">Customer Wise</button>
                            <button type="button" @click="sub = 'drivers'"
                                    :class="sub === 'drivers' ? 'bg-[#E11D2E] text-white' : 'bg-slate-100 text-[#0A2540]'"
                                    class="px-3 py-1 rounded-full text-[11px] font-bold transition">Driver Wise</button>
                        </div>

                        @foreach(['customers' => $debtorChart, 'drivers' => $driverDueChart] as $tabKey => $series)
                            @php $sMax = max(array_column($series, 'value') ?: [1]) ?: 1; @endphp
                            <div x-show="sub === '{{ $tabKey }}'" @if($tabKey !== 'customers') style="display:none" @endif>
                                @if(count($series))
                                    <div class="flex items-end gap-2 h-44 border-b border-slate-200">
                                        @foreach($series as $i => $s)
                                            <div class="flex-1 min-w-0 h-full flex flex-col justify-end items-center" title="{{ $s['name'] }}: PKR {{ number_format($s['value'], 0) }}">
                                                <div class="text-[10px] font-bold text-slate-500 tabular-nums mb-0.5">{{ $short($s['value']) }}</div>
                                                <div class="w-full rounded-t-lg {{ $barColors[$i % count($barColors)] }}" style="height: {{ max(4, ($s['value'] / $sMax) * 85) }}%"></div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="flex gap-2 mt-2">
                                        @foreach($series as $s)
                                            <div class="flex-1 min-w-0 text-[10px] font-semibold text-slate-500 text-center truncate">{{ $s['name'] }}</div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="h-44 flex items-center justify-center text-xs font-bold text-gray-400 uppercase tracking-widest">No outstanding balances</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 3. SECONDARY SALES & PROFIT METRICS (Clean White Cards) --}}
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    @foreach($kpiSales as $k)
                        <div class="jt-card px-4 py-3.5">
                            <div class="text-[10px] font-bold text-slate-500 uppercase tracking-widest truncate">{{ $k['label'] }}</div>
                            <div class="text-base sm:text-lg font-black text-[#0A2540] tabular-nums mt-1 truncate">{{ $k['value'] }}</div>
                            <div class="text-[10px] font-semibold text-slate-500 mt-0.5 truncate">{{ $k['sub'] }}</div>
                        </div>
                    @endforeach
                </div>

            </div>

            {{-- ─── RIGHT COLUMN (Stock Levels Donut Rings + Recent Transactions + Quick Actions) ─── --}}
            <div class="space-y-5">

                {{-- 1. STOCK LEVELS (3 Circular SVG Donut Gauges — Fuel Stock Levels Style) --}}
                <div class="jt-card p-5 sm:p-6">
                    <div class="flex items-center justify-between gap-2 mb-5">
                        <div>
                            <h3 class="text-lg font-black text-[#0A2540]">Stock Levels</h3>
                            <p class="text-xs text-slate-500 font-medium">Total available: {{ number_format($totalStockQty, 0) }} units</p>
                        </div>
                        @if($canStock)
                            <a href="{{ route('stocks.index') }}" class="text-xs font-bold text-[#0A2540] bg-slate-100 hover:bg-gray-100 px-3 py-1.5 rounded-full transition">Manage →</a>
                        @endif
                    </div>

                    <div class="grid grid-cols-3 gap-2 sm:gap-3 text-center">
                        {{-- Ring 1: Warehouse Stock (NAVY) --}}
                        @php $whOffset = round($circ * (1 - $whPct / 100), 2); @endphp
                        <div class="flex flex-col items-center">
                            <div class="relative jt-donut-box flex items-center justify-center">
                                <svg class="jt-donut-box" viewBox="0 0 96 96">
                                    <circle cx="48" cy="48" r="36" fill="none" stroke="#e2e8f0" stroke-width="10"/>
                                    <circle cx="48" cy="48" r="36" fill="none" stroke="#0A2540" stroke-width="10"
                                            stroke-linecap="round" stroke-dasharray="{{ $circ }}" stroke-dashoffset="{{ $whOffset }}"
                                            class="jt-donut-ring"/>
                                </svg>
                                <span class="absolute text-sm sm:text-base font-black text-[#0A2540] tabular-nums">{{ $whPct }}%</span>
                            </div>
                            <div class="text-xs font-black text-[#0A2540] mt-2">Warehouse</div>
                            <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Qty: {{ number_format($warehouseQty, 0) }}</div>
                        </div>

                        {{-- Ring 2: Vehicle Stock (GREEN) --}}
                        @php $vehOffset = round($circ * (1 - $vehPct / 100), 2); @endphp
                        <div class="flex flex-col items-center">
                            <div class="relative jt-donut-box flex items-center justify-center">
                                <svg class="jt-donut-box" viewBox="0 0 96 96">
                                    <circle cx="48" cy="48" r="36" fill="none" stroke="#e2e8f0" stroke-width="10"/>
                                    <circle cx="48" cy="48" r="36" fill="none" stroke="#00A651" stroke-width="10"
                                            stroke-linecap="round" stroke-dasharray="{{ $circ }}" stroke-dashoffset="{{ $vehOffset }}"
                                            class="jt-donut-ring"/>
                                </svg>
                                <span class="absolute text-sm sm:text-base font-black text-[#0A2540] tabular-nums">{{ $vehPct }}%</span>
                            </div>
                            <div class="text-xs font-black text-[#0A2540] mt-2">Vehicles</div>
                            <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Qty: {{ number_format($vehicleQty, 0) }}</div>
                        </div>

                        {{-- Ring 3: Stock Health / Alerts (RED) --}}
                        @php $alertOffset = round($circ * (1 - $alertPct / 100), 2); @endphp
                        <div class="flex flex-col items-center">
                            <div class="relative jt-donut-box flex items-center justify-center">
                                <svg class="jt-donut-box" viewBox="0 0 96 96">
                                    <circle cx="48" cy="48" r="36" fill="none" stroke="#e2e8f0" stroke-width="10"/>
                                    <circle cx="48" cy="48" r="36" fill="none" stroke="#E11D2E" stroke-width="10"
                                            stroke-linecap="round" stroke-dasharray="{{ $circ }}" stroke-dashoffset="{{ $alertOffset }}"
                                            class="jt-donut-ring"/>
                                </svg>
                                <span class="absolute text-sm sm:text-base font-black text-[#0A2540] tabular-nums">{{ $alertPct }}%</span>
                            </div>
                            <div class="text-xs font-black text-[#0A2540] mt-2">In Stock</div>
                            <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Low: {{ $lowStockCount }} · Out: {{ $outOfStockCount }}</div>
                        </div>
                    </div>

                    @if($lowStockItems->count() > 0)
                        <div class="mt-5 pt-4 border-t border-slate-100 space-y-2">
                            <div class="text-[10px] font-black uppercase tracking-widest text-[#E11D2E]">Low Stock Attention</div>
                            @foreach($lowStockItems->take(3) as $stock)
                                <div class="flex items-center justify-between bg-red-50 rounded-xl px-3 py-2 border border-red-100">
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-[#0A2540] truncate">{{ $stock->product->name ?? 'Unknown' }}</div>
                                        <div class="text-[10px] text-slate-500">{{ $stock->location->name ?? '—' }}</div>
                                    </div>
                                    <span class="bg-[#E11D2E] text-white text-[10px] font-black px-2 py-0.5 rounded-full whitespace-nowrap tabular-nums">
                                        {{ $stock->quantity + 0 }} left
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- 2. RECENT TRANSACTIONS (Exact Feed Style + Sales/Purchases/Expenses Tabs) --}}
                <div class="jt-card p-5 sm:p-6" x-data="{ tab: '{{ $defaultTxTab }}' }">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <h3 class="text-lg font-black text-[#0A2540]">Recent Transactions</h3>

                        <div class="flex gap-1 bg-slate-100 p-1 rounded-full">
                            <button type="button" @click="tab = 'all'"
                                    :class="tab === 'all' ? 'bg-[#0A2540] text-white shadow-sm' : 'text-slate-600'"
                                    class="px-2.5 py-1 rounded-full text-[11px] font-bold transition">All</button>
                            <button type="button" @click="tab = 'sales'"
                                    :class="tab === 'sales' ? 'bg-[#00A651] text-white shadow-sm' : 'text-slate-600'"
                                    class="px-2.5 py-1 rounded-full text-[11px] font-bold transition">Sales</button>
                            <button type="button" @click="tab = 'purchases'"
                                    :class="tab === 'purchases' ? 'bg-[#0A2540] text-white shadow-sm' : 'text-slate-600'"
                                    class="px-2.5 py-1 rounded-full text-[11px] font-bold transition">Purchases</button>
                            <button type="button" @click="tab = 'expenses'"
                                    :class="tab === 'expenses' ? 'bg-[#E11D2E] text-white shadow-sm' : 'text-slate-600'"
                                    class="px-2.5 py-1 rounded-full text-[11px] font-bold transition">Expenses</button>
                        </div>
                    </div>

                    {{-- Unified Feed (Default matching image) --}}
                    <div x-show="tab === 'all'" class="divide-y divide-slate-100">
                        @forelse($unifiedTx as $tx)
                            <a href="{{ $tx['url'] }}" class="flex items-center gap-3 py-3 hover:bg-slate-50 -mx-2 px-2 rounded-xl transition">
                                @if($tx['kind'] === 'sale')
                                    <div class="w-10 h-10 rounded-full bg-[#00A651] text-white flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 17L17 7m0 0H9m8 0v8"/></svg>
                                    </div>
                                @elseif($tx['kind'] === 'purchase')
                                    <div class="w-10 h-10 rounded-full bg-[#E11D2E] text-white flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 5v14m0 0l-5-5m5 5l5-5"/></svg>
                                    </div>
                                @else
                                    <div class="w-10 h-10 rounded-full bg-[#0A2540] text-white flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                                    </div>
                                @endif

                                <div class="flex-1 min-w-0">
                                    <div class="text-xs sm:text-sm font-bold text-[#0A2540] truncate">{{ $tx['title'] }}</div>
                                    <div class="text-[11px] text-slate-500 truncate">{{ $tx['sub'] }}</div>
                                </div>

                                <div class="text-right shrink-0">
                                    <div class="text-xs sm:text-sm font-black tabular-nums {{ $tx['kind'] === 'sale' ? 'text-[#00A651]' : 'text-[#E11D2E]' }}">
                                        {{ $tx['kind'] === 'sale' ? '+' : '-' }} PKR {{ number_format($tx['amount'], 0) }}
                                    </div>
                                    @if($tx['due'] > 0)
                                        <div class="text-[10px] font-bold text-slate-500 tabular-nums">Due: {{ number_format($tx['due'], 0) }}</div>
                                    @endif
                                </div>
                            </a>
                        @empty
                            <div class="py-10 text-center text-xs font-bold text-gray-400 uppercase tracking-widest">No recent transactions</div>
                        @endforelse
                    </div>

                    {{-- Sales Tab (Paginated) --}}
                    <div x-show="tab === 'sales'" style="display:none" class="divide-y divide-slate-100">
                        @forelse($recentSales as $sale)
                            @php $due = max(0, (float) $sale->due_amount); @endphp
                            <a href="{{ route('sales.show', $sale) }}" class="flex items-center gap-3 py-3 hover:bg-slate-50 -mx-2 px-2 rounded-xl transition">
                                <div class="w-10 h-10 rounded-full bg-[#00A651] text-white flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 17L17 7m0 0H9m8 0v8"/></svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-xs sm:text-sm font-bold text-[#0A2540] truncate">{{ $sale->customer->name ?? 'Walk-in' }}</div>
                                    <div class="text-[11px] text-slate-500 truncate">{{ optional($sale->created_at)->format('d M, h:i A') }} · Driver: {{ $sale->driver->name ?? '—' }}</div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="text-xs sm:text-sm font-black text-[#00A651] tabular-nums">+ PKR {{ number_format($sale->total_amount, 0) }}</div>
                                    @if($due > 0)
                                        <div class="text-[10px] font-bold text-[#E11D2E] tabular-nums">Due: {{ number_format($due, 0) }}</div>
                                    @endif
                                </div>
                            </a>
                        @empty
                            <div class="py-8 text-center text-xs font-bold text-gray-400 uppercase tracking-widest">No sales yet</div>
                        @endforelse
                        @if($recentSales->hasPages())
                            <div class="pt-3">{{ $recentSales->links() }}</div>
                        @endif
                    </div>

                    {{-- Purchases Tab (Paginated) --}}
                    <div x-show="tab === 'purchases'" style="display:none" class="divide-y divide-slate-100">
                        @forelse($recentPurchases as $purchase)
                            @php $pDue = max(0, (float) $purchase->due_amount); @endphp
                            <a href="{{ route('purchases.show', $purchase) }}" class="flex items-center gap-3 py-3 hover:bg-slate-50 -mx-2 px-2 rounded-xl transition">
                                <div class="w-10 h-10 rounded-full bg-[#E11D2E] text-white flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 5v14m0 0l-5-5m5 5l5-5"/></svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-xs sm:text-sm font-bold text-[#0A2540] truncate">{{ $purchase->supplier->name ?? 'Supplier' }}</div>
                                    <div class="text-[11px] text-slate-500 truncate">{{ optional($purchase->purchase_date)->format('d M Y') ?? '—' }}{{ $purchase->purchase_no ? ' · #' . $purchase->purchase_no : '' }}</div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="text-xs sm:text-sm font-black text-[#E11D2E] tabular-nums">- PKR {{ number_format($purchase->total_amount, 0) }}</div>
                                    @if($pDue > 0)
                                        <div class="text-[10px] font-bold text-[#E11D2E] tabular-nums">Due: {{ number_format($pDue, 0) }}</div>
                                    @endif
                                </div>
                            </a>
                        @empty
                            <div class="py-8 text-center text-xs font-bold text-gray-400 uppercase tracking-widest">No purchases recorded</div>
                        @endforelse
                        @if($recentPurchases->hasPages())
                            <div class="pt-3">{{ $recentPurchases->links() }}</div>
                        @endif
                    </div>

                    {{-- Expenses Tab (Paginated) --}}
                    <div x-show="tab === 'expenses'" style="display:none" class="divide-y divide-slate-100">
                        @forelse($recentExpenses as $expense)
                            <div class="flex items-center gap-3 py-3">
                                <div class="w-10 h-10 rounded-full bg-[#0A2540] text-white flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-xs sm:text-sm font-bold text-[#0A2540] truncate">{{ $expense->title ?: $expense->category_label }}</div>
                                    <div class="text-[11px] text-slate-500 truncate">{{ optional($expense->expense_date)->format('d M Y') }} · {{ $expense->category_label }}</div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="text-xs sm:text-sm font-black text-[#E11D2E] tabular-nums">- PKR {{ number_format($expense->amount, 0) }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="py-8 text-center text-xs font-bold text-gray-400 uppercase tracking-widest">No expenses recorded</div>
                        @endforelse
                        @if($recentExpenses->hasPages())
                            <div class="pt-3">{{ $recentExpenses->links() }}</div>
                        @endif
                    </div>
                </div>

                {{-- 3. QUICK ACTIONS (Pill Buttons — Exact Reference Style) --}}
                <div class="jt-card p-5 sm:p-6">
                    <h3 class="text-lg font-black text-[#0A2540] mb-4">Quick Actions</h3>
                    <div class="flex flex-wrap gap-2.5">
                        @if($canSales)
                            <button type="button" onclick="openReceivePaymentModal()" class="jt-pill-btn bg-[#00A651] shadow-md shadow-green-200">
                                + Receive Payment
                            </button>
                        @endif
                        @foreach($quickActions as $qa)
                            <a href="{{ $qa['url'] }}" class="jt-pill-btn {{ $qa['bg'] }}">
                                {{ $qa['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>

            </div>
        </div>

        {{-- ═════════════ ROW 4: ACTIVE ASSIGNMENTS + BUSINESS FLOW MAP ═════════════ --}}
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
            <div class="xl:col-span-1 jt-card overflow-hidden">
                <div class="grid grid-cols-2 border-b border-slate-100">
                    <a href="{{ route('customers.index') }}" class="px-4 py-3.5 bg-[#0A2540] hover:opacity-95 transition border-r border-b" style="border-color: rgba(255,255,255,0.12);">
                        <div class="text-[10px] font-bold text-blue-200 uppercase tracking-widest">Customers</div>
                        <div class="text-xl font-black text-white tabular-nums mt-0.5">{{ number_format($customerCount) }}</div>
                    </a>
                    <a href="{{ route('products.index') }}" class="px-4 py-3.5 bg-[#00A651] hover:opacity-95 transition border-b" style="border-color: rgba(255,255,255,0.12);">
                        <div class="text-[10px] font-bold text-green-100 uppercase tracking-widest">Products</div>
                        <div class="text-xl font-black text-white tabular-nums mt-0.5">{{ number_format($productCount) }}</div>
                    </a>
                    <a href="{{ route('categories.index') }}" class="px-4 py-3.5 bg-[#E11D2E] hover:opacity-95 transition border-r" style="border-color: rgba(255,255,255,0.12);">
                        <div class="text-[10px] font-bold text-red-100 uppercase tracking-widest">Categories</div>
                        <div class="text-xl font-black text-white tabular-nums mt-0.5">{{ number_format($categoryCount) }}</div>
                    </a>
                    <a href="{{ route('units.index') }}" class="px-4 py-3.5 bg-[#123A62] hover:opacity-95 transition">
                        <div class="text-[10px] font-bold text-blue-200 uppercase tracking-widest">Units</div>
                        <div class="text-xl font-black text-white tabular-nums mt-0.5">{{ number_format($unitCount) }}</div>
                    </a>
                </div>
                <div class="px-5 pt-4 pb-2">
                    <h3 class="font-black text-base text-[#0A2540]">Business Flow Map</h3>
                    <p class="text-[11px] text-slate-500 font-medium">Tap any module to open it directly</p>
                </div>
                <div class="px-4 pb-4 space-y-3 max-h-[420px] overflow-y-auto">
                    @foreach($flow as $group => $items)
                        @if(count($items))
                            <div>
                                <div class="px-1 pt-2 pb-1 text-[10px] font-black text-slate-500 uppercase tracking-[0.18em]">{{ $group }}</div>
                                <div class="space-y-1.5">
                                    @foreach($items as $it)
                                        <a href="{{ $it['url'] }}" class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-red-50 hover:border-[#E11D2E] px-3 py-2 transition">
                                            <span class="w-6 h-6 rounded-full {{ $it['c'] }} text-white text-[10px] font-black flex items-center justify-center shrink-0">{{ $it['n'] }}</span>
                                            <span class="min-w-0">
                                                <span class="block text-xs font-bold text-[#0A2540] leading-tight truncate">{{ $it['title'] }}</span>
                                                <span class="block text-[10px] font-semibold text-slate-500 leading-tight truncate">{{ $it['sub'] }}</span>
                                            </span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="xl:col-span-2 jt-card overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-black text-lg text-[#0A2540]">Active Assignments</h3>
                        <p class="text-xs text-slate-500 font-medium">Vehicles and stock currently in transit</p>
                    </div>
                    <span class="text-[11px] font-bold text-[#00A651] bg-green-50 border border-green-200 px-3 py-1 rounded-full uppercase tracking-wider">In transit</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200">
                                <th class="px-5 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">#</th>
                                <th class="px-5 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">Vehicle</th>
                                <th class="px-5 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">From</th>
                                <th class="px-5 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">To</th>
                                <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($activeAssignments as $assignment)
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-5 py-3.5 text-xs font-bold text-slate-500 tabular-nums">{{ $activeAssignments->firstItem() + $loop->index }}</td>
                                    <td class="px-5 py-3.5 text-xs font-bold text-[#0A2540]">{{ $assignment->vehicle->plate_number ?? $assignment->vehicle->name ?? '—' }}</td>
                                    <td class="px-5 py-3.5 text-xs text-slate-600">{{ $assignment->fromLocation->name ?? '—' }}</td>
                                    <td class="px-5 py-3.5 text-xs text-slate-600">{{ $assignment->toLocation->name ?? '—' }}</td>
                                    <td class="px-5 py-3.5 text-center">
                                        <span class="inline-flex items-center bg-[#0A2540] text-white text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded-full">{{ ucfirst($assignment->status) }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-12 text-center text-xs font-bold text-gray-400 uppercase tracking-widest">No active assignments</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($activeAssignments->hasPages())
                    <div class="px-5 py-3 border-t border-slate-100">{{ $activeAssignments->links() }}</div>
                @endif
            </div>
        </div>

        {{-- ═════════════ SYSTEM OVERVIEW (ADMIN ONLY) ═════════════ --}}
        @if($isAdmin && $systemStats)
            <div>
                <div class="flex items-center gap-2 mb-3">
                    <div class="w-1.5 h-5 bg-[#E11D2E] rounded-full"></div>
                    <h3 class="font-black text-base text-[#0A2540]">System Overview</h3>
                    <span class="text-[10px] font-bold text-[#E11D2E] uppercase tracking-widest">Admin only</span>
                </div>
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    @php
                        $sysCards = [
                            ['Users',       $systemStats['total_users'],       route('users.index')],
                            ['Roles',       $systemStats['total_roles'],       route('roles.index')],
                            ['Permissions', $systemStats['total_permissions'], route('roles.index')],
                            ['Vehicles',    $systemStats['total_vehicles'],    route('vehicles.index')],
                            ['Products',    $systemStats['total_products'],    route('products.index')],
                            ['Categories',  $systemStats['total_categories'],  route('categories.index')],
                            ['Units',       $systemStats['total_units'],       route('units.index')],
                            ['Customers',   $systemStats['total_customers'],   route('customers.index')],
                        ];
                    @endphp
                    @foreach($sysCards as [$sysLabel, $sysValue, $sysUrl])
                        @php $sc = $sysColors[$loop->index % count($sysColors)]; @endphp
                        <a href="{{ $sysUrl }}" class="block rounded-2xl px-4 py-4 text-center {{ $sc['box'] }} hover:-translate-y-0.5 transition">
                            <div class="text-[10px] font-bold {{ $sc['label'] }} uppercase tracking-widest">{{ $sysLabel }}</div>
                            <div class="text-2xl font-black {{ $sc['value'] }} tabular-nums mt-1">{{ $sysValue }}</div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

    </div>

    @include('payments.partials.receive-modal')

    @push('scripts')
    <script>
        function liveSearch() {
            return {
                q: '',
                results: [],
                loading: false,
                open: false,
                timer: null,
                init() {},
                run() {
                    clearTimeout(this.timer);
                    const term = this.q.trim();
                    if (term.length < 2) {
                        this.results = [];
                        this.open = false;
                        return;
                    }
                    this.loading = true;
                    this.open = true;
                    this.timer = setTimeout(() => {
                        fetch(`{{ route('dashboard.search') }}?q=${encodeURIComponent(term)}`, {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(r => {
                            if (!r.ok) throw new Error('HTTP ' + r.status);
                            return r.json();
                        })
                        .then(d => {
                            this.results = Array.isArray(d.results) ? d.results : [];
                            this.open = true;
                        })
                        .catch(err => {
                            console.error('Dashboard search error:', err);
                            this.results = [];
                        })
                        .finally(() => {
                            this.loading = false;
                        });
                    }, 200);
                }
            }
        }

        function adminMobileHome() {
            return {
                tab: @js($admMobileSubTab ?? 'transactions'),
                search: '',
                showFilterBar: false,
                filterMode: 'all',
                partyFilter: 'all',
                transactions: @json($mobileTransactions ?? []),
                parties: @json($mobileParties ?? []),
                selectedParty: null,
                selectedTxn: null,
                addPartyModal: false,
                savingParty: false,
                partyError: '',
                newParty: { name: '', phone: '', type: 'retail' },

                get filteredTransactions() {
                    const q = this.search.trim().toLowerCase();
                    return this.transactions.filter(t => {
                        if (this.filterMode === 'sale' && t.kind !== 'sale') return false;
                        if (this.filterMode === 'payment' && t.kind !== 'payment') return false;
                        if (this.filterMode === 'due' && !(t.kind === 'sale' && t.balance > 0)) return false;
                        if (!q) return true;
                        return (t.customer_name || '').toLowerCase().includes(q)
                            || (t.ref || '').toLowerCase().includes(q)
                            || (t.date_display || '').toLowerCase().includes(q)
                            || (t.badge || '').toLowerCase().includes(q);
                    });
                },

                get filteredParties() {
                    const q = this.search.trim().toLowerCase();
                    return this.parties.filter(p => {
                        if (this.partyFilter === 'due' && !(p.due > 0)) return false;
                        if (this.partyFilter === 'settled' && p.due > 0) return false;
                        if (!q) return true;
                        return (p.name || '').toLowerCase().includes(q)
                            || (p.phone || '').toLowerCase().includes(q);
                    });
                },

                formatMoney(val) {
                    return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                },
                formatWhole(val) {
                    return Math.round(Number(val || 0)).toLocaleString('en-US');
                },

                async submitNewParty() {
                    if (!this.newParty.name.trim()) {
                        this.partyError = 'Party name zaroori hai.';
                        return;
                    }
                    this.savingParty = true;
                    this.partyError = '';
                    try {
                        const res = await fetch(@json(route('customers.quickStore')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                            },
                            body: JSON.stringify(this.newParty)
                        });
                        const data = await res.json();
                        if (!res.ok || !data.success) {
                            this.partyError = data.message || 'Party save nahi ho saki.';
                            this.savingParty = false;
                            return;
                        }
                        const c = data.customer;
                        this.parties.unshift({
                            id: c.id, name: c.name, phone: c.phone || '', type: c.type || 'retail',
                            due: 0, last_date: null,
                            ledger_url: @json(url('customers')) + '/' + c.id + '/ledger',
                            pos_url: @json(route('sales.create')) + '?customer_id=' + c.id
                        });
                        this.newParty = { name: '', phone: '', type: 'retail' };
                        this.addPartyModal = false;
                    } catch (e) {
                        this.partyError = 'Network error. Dobara try karein.';
                    } finally {
                        this.savingParty = false;
                    }
                },

                shareTxn(txn) {
                    const brand = @json(\App\Models\SiteSetting::brandContext()['full_name'] ?? 'Jalil Traders');
                    const msg = `*${brand}*\n${txn.badge} #${txn.ref}\nParty: ${txn.customer_name}\nDate: ${txn.date_display}\nTotal: Rs. ${this.formatMoney(txn.total)}\n${txn.secondary_lbl}: Rs. ${this.formatMoney(txn.balance)}`;
                    const phone = (txn.phone || '').replace(/[^0-9]/g, '');
                    const url = phone ? `https://wa.me/${phone.startsWith('0') ? '92' + phone.slice(1) : phone}?text=${encodeURIComponent(msg)}` : `https://wa.me/?text=${encodeURIComponent(msg)}`;
                    window.open(url, '_blank');
                }
            };
        }
    </script>
    @endpush
</x-app-layout>
