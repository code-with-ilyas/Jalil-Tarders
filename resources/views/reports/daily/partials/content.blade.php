<div id="daily-report-meta" data-label="{{ $dateLabel }} · {{ $branchLabel }}" class="hidden"></div>

{{-- ═══════════════════════════════════════════════════════ --}}
{{-- ROW 1: 4 HERO DAY-CLOSING KPI CARDS                     --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="bg-[#0A2540] rounded-2xl p-4 sm:p-5 shadow-lg shadow-slate-300 text-center flex flex-col items-center justify-center">
        <div class="text-xs font-semibold text-blue-100 tracking-wide">Net Daily Sales ({{ $summary['total_invoices'] }} Bills)</div>
        <div class="text-xl sm:text-2xl font-black text-white tabular-nums mt-1 leading-tight">
            PKR {{ number_format($summary['net_sales'], 0) }}
        </div>
        <div class="mt-1.5 text-[11px] font-semibold text-blue-200">
            Gross {{ number_format($summary['gross_sales'], 0) }} − Returns {{ number_format($summary['returns_total'], 0) }}
        </div>
    </div>

    <div class="bg-[#00A651] rounded-2xl p-4 sm:p-5 shadow-lg shadow-green-200 text-center flex flex-col items-center justify-center">
        <div class="text-xs font-semibold text-green-100 tracking-wide">Sales Paid (Today Invoices)</div>
        <div class="text-xl sm:text-2xl font-black text-white tabular-nums mt-1 leading-tight">
            PKR {{ number_format($summary['sales_paid'], 0) }}
        </div>
        <div class="mt-1.5 text-[11px] font-semibold text-green-100">
            + Baqaya Recoveries: PKR {{ number_format($summary['baqaya_received'], 0) }} ({{ $summary['baqaya_count'] }})
        </div>
    </div>

    <div class="bg-[#E11D2E] rounded-2xl p-4 sm:p-5 shadow-lg shadow-red-200 text-center flex flex-col items-center justify-center">
        <div class="text-xs font-semibold text-red-100 tracking-wide">Credit Given &amp; Day Outflow</div>
        <div class="text-xl sm:text-2xl font-black text-white tabular-nums mt-1 leading-tight">
            PKR {{ number_format($summary['sales_due'] + $summary['cash_outflow'], 0) }}
        </div>
        <div class="mt-1.5 text-[11px] font-semibold text-red-100">
            Udhar {{ number_format($summary['sales_due'], 0) }} · Exp/Sup/Ref {{ number_format($summary['cash_outflow'], 0) }}
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-md text-center flex flex-col items-center justify-center">
        <div class="text-xs font-semibold text-slate-600 tracking-wide">Net Cash After Outflows</div>
        <div class="text-xl sm:text-2xl font-black {{ $summary['net_after_outflow'] < 0 ? 'text-[#E11D2E]' : 'text-[#0A2540]' }} tabular-nums mt-1 leading-tight">
            PKR {{ number_format($summary['net_after_outflow'], 0) }}
        </div>
        <div class="mt-1.5 text-[11px] font-bold text-slate-500">
            Paid ({{ number_format($summary['sales_paid'], 0) }}) − Outflow ({{ number_format($summary['cash_outflow'], 0) }})
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════ --}}
{{-- ROW 2: MAIN SYSTEM vs DRIVERS SIDE SPLIT                --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    {{-- Main System / POS --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 bg-[#0A2540] text-white flex items-center justify-between">
            <div>
                <span class="text-[10px] font-black uppercase tracking-widest text-blue-200 block">Counter &amp; Office</span>
                <h3 class="text-sm font-black tracking-tight">Main System Sales (POS / Shopkeeper)</h3>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-white/15 text-xs font-black">{{ $summary['main_count'] }} Bills</span>
        </div>
        <div class="grid grid-cols-3 divide-x divide-slate-100 text-center">
            <div class="p-4">
                <div class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Billed</div>
                <div class="text-base sm:text-lg font-black text-[#0A2540] tabular-nums mt-1">{{ number_format($summary['main_billed'], 0) }}</div>
            </div>
            <div class="p-4">
                <div class="text-[10px] font-black text-[#00A651] uppercase tracking-wider">Paid</div>
                <div class="text-base sm:text-lg font-black text-[#00A651] tabular-nums mt-1">{{ number_format($summary['main_paid'], 0) }}</div>
            </div>
            <div class="p-4">
                <div class="text-[10px] font-black text-[#E11D2E] uppercase tracking-wider">Due / Udhar</div>
                <div class="text-base sm:text-lg font-black text-[#E11D2E] tabular-nums mt-1">{{ number_format($summary['main_due'], 0) }}</div>
            </div>
        </div>
    </div>

    {{-- Drivers Side --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 bg-[#123A62] text-white flex items-center justify-between">
            <div>
                <span class="text-[10px] font-black uppercase tracking-widest text-emerald-200 block">Field / Van Delivery</span>
                <h3 class="text-sm font-black tracking-tight">Drivers Side Sales &amp; Loads</h3>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-white/15 text-xs font-black">{{ $summary['driver_count'] }} Bills</span>
        </div>
        <div class="grid grid-cols-3 divide-x divide-slate-100 text-center">
            <div class="p-4">
                <div class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Billed</div>
                <div class="text-base sm:text-lg font-black text-[#0A2540] tabular-nums mt-1">{{ number_format($summary['driver_billed'], 0) }}</div>
            </div>
            <div class="p-4">
                <div class="text-[10px] font-black text-[#00A651] uppercase tracking-wider">Paid</div>
                <div class="text-base sm:text-lg font-black text-[#00A651] tabular-nums mt-1">{{ number_format($summary['driver_paid'], 0) }}</div>
            </div>
            <div class="p-4">
                <div class="text-[10px] font-black text-[#E11D2E] uppercase tracking-wider">Due / Udhar</div>
                <div class="text-base sm:text-lg font-black text-[#E11D2E] tabular-nums mt-1">{{ number_format($summary['driver_due'], 0) }}</div>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════ --}}
{{-- SECTION COUNTS MINI STRIP (OVERVIEW)                    --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<div x-show="activeTab === 'all'" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
    <div class="bg-white rounded-xl border border-slate-200 p-3 text-center">
        <div class="text-[10px] font-black text-slate-400 uppercase">Baqaya Received</div>
        <div class="text-sm font-black text-[#00A651] mt-0.5 tabular-nums">PKR {{ number_format($summary['baqaya_received'], 0) }}</div>
        <div class="text-[10px] text-slate-500">{{ $summary['baqaya_count'] }} receipts</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-3 text-center">
        <div class="text-[10px] font-black text-slate-400 uppercase">Expenses</div>
        <div class="text-sm font-black text-[#E11D2E] mt-0.5 tabular-nums">PKR {{ number_format($summary['expenses_total'], 0) }}</div>
        <div class="text-[10px] text-slate-500">{{ $summary['expenses_count'] }} entries</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-3 text-center">
        <div class="text-[10px] font-black text-slate-400 uppercase">Purchases</div>
        <div class="text-sm font-black text-[#0A2540] mt-0.5 tabular-nums">PKR {{ number_format($summary['purchases_total'], 0) }}</div>
        <div class="text-[10px] text-slate-500">{{ $summary['purchases_count'] }} bills</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-3 text-center">
        <div class="text-[10px] font-black text-slate-400 uppercase">Supplier Paid</div>
        <div class="text-sm font-black text-[#E11D2E] mt-0.5 tabular-nums">PKR {{ number_format($summary['supplier_paid'], 0) }}</div>
        <div class="text-[10px] text-slate-500">{{ $summary['supplier_paid_count'] }} payments</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-3 text-center">
        <div class="text-[10px] font-black text-slate-400 uppercase">Sale Returns</div>
        <div class="text-sm font-black text-amber-600 mt-0.5 tabular-nums">PKR {{ number_format($summary['returns_total'], 0) }}</div>
        <div class="text-[10px] text-slate-500">{{ $summary['returns_count'] }} returns</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-3 text-center">
        <div class="text-[10px] font-black text-slate-400 uppercase">Stock Ops / Logs</div>
        <div class="text-sm font-black text-[#0A2540] mt-0.5 tabular-nums">{{ $summary['assignments_count'] }} / {{ $summary['activity_count'] }}</div>
        <div class="text-[10px] text-slate-500">dispatches / logs</div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════ --}}
{{-- 1. DRIVERS SIDE SECTION                                 --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<div x-show="activeTab === 'all' || activeTab === 'drivers'" class="space-y-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
            <div>
                <h3 class="text-sm font-black text-[#0A2540]">Drivers Side — Daily Summary (Sales, Loads &amp; Recoveries)</h3>
                <p class="text-[11px] text-slate-500">Har driver ka aaj ka load, bills, wasooli aur udhar hisaab</p>
            </div>
            <span class="text-xs font-bold text-slate-500">{{ $driverSummary->count() }} Drivers</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-black tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-3 py-3 text-left w-12">S.No</th>
                        <th class="px-4 py-3 text-left">Driver</th>
                        <th class="px-4 py-3 text-left">Vehicle</th>
                        <th class="px-4 py-3 text-right">Loads / Qty</th>
                        <th class="px-4 py-3 text-right">Returned Qty</th>
                        <th class="px-4 py-3 text-right">Invoices</th>
                        <th class="px-4 py-3 text-right">Billed (PKR)</th>
                        <th class="px-4 py-3 text-right">Paid (PKR)</th>
                        <th class="px-4 py-3 text-right">Due (PKR)</th>
                        <th class="px-4 py-3 text-right">Baqaya Coll.</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($driverSummary as $row)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-3 py-2.5 text-slate-500 font-bold tabular-nums">{{ $loop->iteration }}</td>
                            <td class="px-4 py-2.5 font-bold text-[#0A2540]">
                                <a href="{{ route('drivers.show', $row['driver']) }}" class="hover:text-[#E11D2E] hover:underline">
                                    {{ $row['driver']->name }}
                                </a>
                            </td>
                            <td class="px-4 py-2.5 text-slate-600">
                                {{ $row['vehicle']?->plate_number ?? '—' }}
                            </td>
                            <td class="px-4 py-2.5 text-right tabular-nums">
                                {{ $row['assignments_count'] }} ({{ number_format($row['loaded_qty'], 2) }})
                            </td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-600">
                                {{ number_format($row['returned_qty'], 2) }}
                            </td>
                            <td class="px-4 py-2.5 text-right font-bold tabular-nums">{{ $row['invoices'] }}</td>
                            <td class="px-4 py-2.5 text-right font-black text-[#0A2540] tabular-nums">{{ number_format($row['billed'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-bold text-[#00A651] tabular-nums">{{ number_format($row['paid'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-bold text-[#E11D2E] tabular-nums">{{ number_format($row['due'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-bold text-emerald-700 tabular-nums">
                                {{ number_format($row['recoveries_amount'], 2) }} ({{ $row['recoveries_count'] }})
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-6 text-center text-slate-400 font-medium">No drivers found for this selection.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Driver Invoices Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-black text-[#0A2540]">Drivers Invoices ({{ $driverSales->count() }})</h3>
            <span class="text-xs font-black text-[#0A2540] tabular-nums">PKR {{ number_format($summary['driver_billed'], 2) }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-black tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-3 py-2.5 text-left w-12">S.No</th>
                        <th class="px-4 py-2.5 text-left">Time</th>
                        <th class="px-4 py-2.5 text-left">Invoice #</th>
                        <th class="px-4 py-2.5 text-left">Driver</th>
                        <th class="px-4 py-2.5 text-left">Customer</th>
                        <th class="px-4 py-2.5 text-left">Method</th>
                        <th class="px-4 py-2.5 text-right">Total</th>
                        <th class="px-4 py-2.5 text-right">Paid</th>
                        <th class="px-4 py-2.5 text-right">Due</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($driverSales as $sale)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-3 py-2 text-slate-500 font-bold tabular-nums">{{ $loop->iteration }}</td>
                            <td class="px-4 py-2 text-slate-500 whitespace-nowrap">{{ $sale->created_at?->format('h:i A') }}</td>
                            <td class="px-4 py-2 font-bold text-[#0A2540]">
                                <a href="{{ route('sales.show', $sale) }}" class="hover:text-[#E11D2E] hover:underline">{{ $sale->invoice_no }}</a>
                            </td>
                            <td class="px-4 py-2 font-semibold text-slate-700">{{ $sale->driver?->name ?? $sale->creator?->name ?? '—' }}</td>
                            <td class="px-4 py-2 text-slate-700">{{ $sale->customer?->name ?? 'Walk-in Customer' }}</td>
                            <td class="px-4 py-2 uppercase text-[10px] font-bold text-slate-600">{{ $sale->payment_type }}</td>
                            <td class="px-4 py-2 text-right font-black text-[#0A2540] tabular-nums">{{ number_format($sale->total_amount, 2) }}</td>
                            <td class="px-4 py-2 text-right font-bold text-[#00A651] tabular-nums">{{ number_format($sale->paid_amount, 2) }}</td>
                            <td class="px-4 py-2 text-right font-bold text-[#E11D2E] tabular-nums">{{ number_format($sale->due_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-5 text-center text-slate-400">No driver sales recorded on {{ $dateLabel }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════ --}}
{{-- 2. MAIN SYSTEM (POS / SHOPKEEPER) SALES                 --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<div x-show="activeTab === 'all' || activeTab === 'main'" class="space-y-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
            <div>
                <h3 class="text-sm font-black text-[#0A2540]">Main System Sales — POS &amp; Counter Invoices ({{ $mainSales->count() }})</h3>
                <p class="text-[11px] text-slate-500">Admin aur Shopkeepers ki counter/office sales</p>
            </div>
            <span class="text-xs font-black text-[#0A2540] tabular-nums">PKR {{ number_format($summary['main_billed'], 2) }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-black tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-3 py-2.5 text-left w-12">S.No</th>
                        <th class="px-4 py-2.5 text-left">Time</th>
                        <th class="px-4 py-2.5 text-left">Invoice #</th>
                        <th class="px-4 py-2.5 text-left">Customer</th>
                        <th class="px-4 py-2.5 text-left">Location</th>
                        <th class="px-4 py-2.5 text-left">Created By</th>
                        <th class="px-4 py-2.5 text-left">Method</th>
                        <th class="px-4 py-2.5 text-right">Total</th>
                        <th class="px-4 py-2.5 text-right">Paid</th>
                        <th class="px-4 py-2.5 text-right">Due</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($mainSales as $sale)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-3 py-2 text-slate-500 font-bold tabular-nums">{{ $loop->iteration }}</td>
                            <td class="px-4 py-2 text-slate-500 whitespace-nowrap">{{ $sale->created_at?->format('h:i A') }}</td>
                            <td class="px-4 py-2 font-bold text-[#0A2540]">
                                <a href="{{ route('sales.show', $sale) }}" class="hover:text-[#E11D2E] hover:underline">{{ $sale->invoice_no }}</a>
                            </td>
                            <td class="px-4 py-2 text-slate-700">{{ $sale->customer?->name ?? 'Walk-in Customer' }}</td>
                            <td class="px-4 py-2 text-slate-500">{{ $sale->location?->name ?? '—' }}</td>
                            <td class="px-4 py-2 text-slate-700">{{ $sale->creator?->name ?? '—' }}</td>
                            <td class="px-4 py-2 uppercase text-[10px] font-bold text-slate-600">{{ $sale->payment_type }}</td>
                            <td class="px-4 py-2 text-right font-black text-[#0A2540] tabular-nums">{{ number_format($sale->total_amount, 2) }}</td>
                            <td class="px-4 py-2 text-right font-bold text-[#00A651] tabular-nums">{{ number_format($sale->paid_amount, 2) }}</td>
                            <td class="px-4 py-2 text-right font-bold text-[#E11D2E] tabular-nums">{{ number_format($sale->due_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-5 text-center text-slate-400">No main system sales recorded on {{ $dateLabel }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Staff Leaderboard + Sale Returns --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-100">
                <h3 class="text-sm font-black text-[#0A2540]">Sales by User (Staff &amp; Drivers)</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-black border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2.5 text-left w-12">S.No</th>
                            <th class="px-4 py-2.5 text-left">User</th>
                            <th class="px-4 py-2.5 text-left">Role</th>
                            <th class="px-4 py-2.5 text-right">Bills</th>
                            <th class="px-4 py-2.5 text-right">Billed</th>
                            <th class="px-4 py-2.5 text-right">Paid</th>
                            <th class="px-4 py-2.5 text-right">Due</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($staffBreakdown as $staff)
                            <tr>
                                <td class="px-3 py-2 text-slate-500 font-bold tabular-nums">{{ $loop->iteration }}</td>
                                <td class="px-4 py-2 font-bold text-[#0A2540]">{{ $staff['user_name'] }}</td>
                                <td class="px-4 py-2 text-slate-500">{{ $staff['role_name'] }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ $staff['invoices'] }}</td>
                                <td class="px-4 py-2 text-right font-bold tabular-nums">{{ number_format($staff['billed'], 2) }}</td>
                                <td class="px-4 py-2 text-right text-[#00A651] tabular-nums">{{ number_format($staff['paid'], 2) }}</td>
                                <td class="px-4 py-2 text-right text-[#E11D2E] tabular-nums">{{ number_format($staff['due'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-5 text-center text-slate-400">No user sales today.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-black text-[#0A2540]">Sale Returns ({{ $saleReturns->count() }})</h3>
                <span class="text-xs font-black text-amber-600 tabular-nums">PKR {{ number_format($summary['returns_total'], 2) }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-black border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2.5 text-left w-12">S.No</th>
                            <th class="px-4 py-2.5 text-left">Return #</th>
                            <th class="px-4 py-2.5 text-left">Invoice</th>
                            <th class="px-4 py-2.5 text-left">Customer</th>
                            <th class="px-4 py-2.5 text-left">Method</th>
                            <th class="px-4 py-2.5 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($saleReturns as $ret)
                            <tr>
                                <td class="px-3 py-2 text-slate-500 font-bold tabular-nums">{{ $loop->iteration }}</td>
                                <td class="px-4 py-2 font-bold text-[#0A2540]">{{ $ret->return_no }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ $ret->sale?->invoice_no ?? '—' }}</td>
                                <td class="px-4 py-2 text-slate-700">{{ $ret->customer?->name ?? 'Walk-in' }}</td>
                                <td class="px-4 py-2 uppercase text-[10px] font-bold">{{ $ret->refund_method }}</td>
                                <td class="px-4 py-2 text-right font-bold text-amber-700 tabular-nums">{{ number_format($ret->total_return_amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-5 text-center text-slate-400">No sale returns today.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════ --}}
{{-- 3. PAYMENTS (BAQAYA RECOVERIES), SUPPLIER PAYMENTS & EXPENSES --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<div x-show="activeTab === 'all' || activeTab === 'payments'" class="space-y-4">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        {{-- Baqaya / Customer Recoveries --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-black text-[#0A2540]">Customer / Baqaya Recoveries ({{ $payments->count() }})</h3>
                    <p class="text-[11px] text-slate-500">Udhar wasooli &amp; customer ledger receipts</p>
                </div>
                <span class="text-xs font-black text-[#00A651] tabular-nums">PKR {{ number_format($summary['baqaya_received'], 2) }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-black border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2.5 text-left w-12">S.No</th>
                            <th class="px-4 py-2.5 text-left">Time</th>
                            <th class="px-4 py-2.5 text-left">Customer</th>
                            <th class="px-4 py-2.5 text-left">Received By</th>
                            <th class="px-4 py-2.5 text-left">Method</th>
                            <th class="px-4 py-2.5 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payments as $pay)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-3 py-2 text-slate-500 font-bold tabular-nums">{{ $loop->iteration }}</td>
                                <td class="px-4 py-2 text-slate-500 whitespace-nowrap">{{ $pay->created_at?->format('h:i A') }}</td>
                                <td class="px-4 py-2 font-bold text-[#0A2540]">
                                    @if($pay->customer)
                                        <a href="{{ route('baqaya.show', $pay->customer) }}" class="hover:text-[#E11D2E] hover:underline">{{ $pay->customer->name }}</a>
                                    @else
                                        Customer #{{ $pay->customer_id }}
                                    @endif
                                </td>
                                <td class="px-4 py-2 text-slate-600">{{ $pay->receivedByName() ?? $pay->creator?->name ?? '—' }}</td>
                                <td class="px-4 py-2 uppercase text-[10px] font-bold">{{ $pay->payment_method ?? 'cash' }}</td>
                                <td class="px-4 py-2 text-right font-black text-[#00A651] tabular-nums">{{ number_format($pay->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-5 text-center text-slate-400">No baqaya recoveries logged today.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Daily Expenses --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-black text-[#0A2540]">Daily Expenses ({{ $expenses->count() }})</h3>
                    <p class="text-[11px] text-slate-500">Fuel, tea, transport, salary aur shop kharchay</p>
                </div>
                <span class="text-xs font-black text-[#E11D2E] tabular-nums">PKR {{ number_format($summary['expenses_total'], 2) }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-black border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2.5 text-left w-12">S.No</th>
                            <th class="px-4 py-2.5 text-left">Title</th>
                            <th class="px-4 py-2.5 text-left">Category</th>
                            <th class="px-4 py-2.5 text-left">Method</th>
                            <th class="px-4 py-2.5 text-left">By</th>
                            <th class="px-4 py-2.5 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($expenses as $exp)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-3 py-2 text-slate-500 font-bold tabular-nums">{{ $loop->iteration }}</td>
                                <td class="px-4 py-2 font-bold text-[#0A2540]">{{ $exp->title }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ $exp->category_label }}</td>
                                <td class="px-4 py-2 uppercase text-[10px] font-bold">{{ $exp->payment_method ?? 'cash' }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ $exp->creator?->name ?? '—' }}</td>
                                <td class="px-4 py-2 text-right font-black text-[#E11D2E] tabular-nums">{{ number_format($exp->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-5 text-center text-slate-400">No expenses logged today.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Supplier Payments Paid Today --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-black text-[#0A2540]">Supplier Payments Paid ({{ $purchasePayments->count() }})</h3>
            <span class="text-xs font-black text-[#E11D2E] tabular-nums">PKR {{ number_format($summary['supplier_paid'], 2) }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-black border-b border-slate-200">
                    <tr>
                        <th class="px-3 py-2.5 text-left w-12">S.No</th>
                        <th class="px-4 py-2.5 text-left">Time</th>
                        <th class="px-4 py-2.5 text-left">Purchase #</th>
                        <th class="px-4 py-2.5 text-left">Supplier</th>
                        <th class="px-4 py-2.5 text-left">Method / Ref</th>
                        <th class="px-4 py-2.5 text-left">By</th>
                        <th class="px-4 py-2.5 text-right">Amount Paid</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($purchasePayments as $pp)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-3 py-2 text-slate-500 font-bold tabular-nums">{{ $loop->iteration }}</td>
                            <td class="px-4 py-2 text-slate-500">{{ ($pp->paid_at ?? $pp->created_at)?->format('h:i A') }}</td>
                            <td class="px-4 py-2 font-bold text-[#0A2540]">
                                @if($pp->purchase)
                                    <a href="{{ route('purchases.show', $pp->purchase) }}" class="hover:text-[#E11D2E] hover:underline">{{ $pp->purchase->purchase_no }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-2 text-slate-700">{{ $pp->supplier?->name ?? '—' }}</td>
                            <td class="px-4 py-2 text-slate-600 uppercase text-[10px] font-bold">
                                {{ $pp->payment_method }} {{ $pp->reference_no ? '· ' . $pp->reference_no : '' }}
                            </td>
                            <td class="px-4 py-2 text-slate-600">{{ $pp->createdBy?->name ?? '—' }}</td>
                            <td class="px-4 py-2 text-right font-black text-[#E11D2E] tabular-nums">{{ number_format($pp->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-5 text-center text-slate-400">No supplier payments made today.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════ --}}
{{-- 4. PURCHASES & STOCK DISPATCH / MOVEMENTS               --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<div x-show="activeTab === 'all' || activeTab === 'stock'" class="space-y-4">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        {{-- Purchases Created Today --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-black text-[#0A2540]">Purchases ({{ $purchases->count() }})</h3>
                <span class="text-xs font-black text-[#0A2540] tabular-nums">PKR {{ number_format($summary['purchases_total'], 2) }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-black border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2.5 text-left w-12">S.No</th>
                            <th class="px-4 py-2.5 text-left">PO #</th>
                            <th class="px-4 py-2.5 text-left">Supplier</th>
                            <th class="px-4 py-2.5 text-left">Status</th>
                            <th class="px-4 py-2.5 text-right">Total</th>
                            <th class="px-4 py-2.5 text-right">Due</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($purchases as $pur)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-3 py-2 text-slate-500 font-bold tabular-nums">{{ $loop->iteration }}</td>
                                <td class="px-4 py-2 font-bold text-[#0A2540]">
                                    <a href="{{ route('purchases.show', $pur) }}" class="hover:text-[#E11D2E] hover:underline">{{ $pur->purchase_no }}</a>
                                </td>
                                <td class="px-4 py-2 text-slate-700">{{ $pur->supplier?->name ?? '—' }}</td>
                                <td class="px-4 py-2 uppercase text-[10px] font-bold">{{ $pur->status }}</td>
                                <td class="px-4 py-2 text-right font-bold tabular-nums">{{ number_format($pur->total_amount, 2) }}</td>
                                <td class="px-4 py-2 text-right text-[#E11D2E] font-bold tabular-nums">{{ number_format($pur->due_amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-5 text-center text-slate-400">No purchases recorded today.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Stock Assignments / Dispatches --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-black text-[#0A2540]">Stock Dispatches &amp; Vehicle Loads ({{ $stockAssignments->count() }})</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-black border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2.5 text-left w-12">S.No</th>
                            <th class="px-4 py-2.5 text-left">Dispatch #</th>
                            <th class="px-4 py-2.5 text-left">Route (From → To)</th>
                            <th class="px-4 py-2.5 text-left">Driver</th>
                            <th class="px-4 py-2.5 text-left">Status</th>
                            <th class="px-4 py-2.5 text-right">Loaded Qty</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($stockAssignments as $sa)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-3 py-2 text-slate-500 font-bold tabular-nums">{{ $loop->iteration }}</td>
                                <td class="px-4 py-2 font-bold text-[#0A2540]">
                                    <a href="{{ route('stock-assignments.show', $sa) }}" class="hover:text-[#E11D2E] hover:underline">{{ $sa->assignment_no }}</a>
                                </td>
                                <td class="px-4 py-2 text-slate-600">
                                    {{ $sa->fromLocation?->name ?? '—' }} → {{ $sa->toLocation?->name ?? '—' }}
                                </td>
                                <td class="px-4 py-2 text-slate-700">{{ $sa->vehicle?->driver?->name ?? '—' }}</td>
                                <td class="px-4 py-2 uppercase text-[10px] font-bold">{{ $sa->status }}</td>
                                <td class="px-4 py-2 text-right font-bold tabular-nums">{{ number_format($sa->items->sum('quantity'), 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-5 text-center text-slate-400">No stock assignments today.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Stock Movements --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-black text-[#0A2540]">Stock Movements ({{ $summary['movements_count'] }})</h3>
            <span class="text-[11px] text-slate-500">Latest 100 entries shown</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-black border-b border-slate-200">
                    <tr>
                        <th class="px-3 py-2.5 text-left w-12">S.No</th>
                        <th class="px-4 py-2.5 text-left">Time</th>
                        <th class="px-4 py-2.5 text-left">Product</th>
                        <th class="px-4 py-2.5 text-left">Type</th>
                        <th class="px-4 py-2.5 text-left">From → To</th>
                        <th class="px-4 py-2.5 text-right">Qty</th>
                        <th class="px-4 py-2.5 text-left">Notes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($stockMovements as $mv)
                        <tr>
                            <td class="px-3 py-2 text-slate-500 font-bold tabular-nums">{{ $loop->iteration }}</td>
                            <td class="px-4 py-2 text-slate-500 whitespace-nowrap">{{ $mv->created_at?->format('h:i A') }}</td>
                            <td class="px-4 py-2 font-bold text-[#0A2540]">{{ $mv->product?->name ?? 'Product #' . $mv->product_id }}</td>
                            <td class="px-4 py-2 uppercase text-[10px] font-bold text-slate-600">{{ $mv->type }}</td>
                            <td class="px-4 py-2 text-slate-600">{{ $mv->fromLocation?->name ?? '—' }} → {{ $mv->toLocation?->name ?? '—' }}</td>
                            <td class="px-4 py-2 text-right font-bold tabular-nums">{{ number_format($mv->quantity, 2) }}</td>
                            <td class="px-4 py-2 text-slate-500">{{ \Illuminate\Support\Str::limit($mv->notes ?? '—', 50) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-5 text-center text-slate-400">No stock movements today.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════ --}}
{{-- 5. SYSTEM ACTIVITY AUDIT TIMELINE                       --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<div x-show="activeTab === 'all' || activeTab === 'activities'" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
        <div>
            <h3 class="text-sm font-black text-[#0A2540]">Daily System Activity Log ({{ $summary['activity_count'] }})</h3>
            <p class="text-[11px] text-slate-500">Har module me subah se raat tak ki gayi changes aur entries</p>
        </div>
        <span class="text-[11px] text-slate-500">Latest 120 events</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-black border-b border-slate-200">
                <tr>
                    <th class="px-3 py-2.5 text-left w-12">S.No</th>
                    <th class="px-4 py-2.5 text-left">Time</th>
                    <th class="px-4 py-2.5 text-left">User</th>
                    <th class="px-4 py-2.5 text-left">Action</th>
                    <th class="px-4 py-2.5 text-left">Module / Record</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($activityLogs as $log)
                    <tr class="hover:bg-slate-50/80">
                        <td class="px-3 py-2 text-slate-500 font-bold tabular-nums">{{ $loop->iteration }}</td>
                        <td class="px-4 py-2 text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('h:i:s A') }}</td>
                        <td class="px-4 py-2 font-bold text-[#0A2540]">{{ $log->causer_name ?? 'System' }}</td>
                        <td class="px-4 py-2">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-slate-100 text-[#0A2540]">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td class="px-4 py-2 text-slate-600">
                            {{ class_basename((string) $log->model_type) }} #{{ $log->record_id }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-5 text-center text-slate-400">No activity logs recorded on {{ $dateLabel }}.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
