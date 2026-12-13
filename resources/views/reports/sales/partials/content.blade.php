{{-- ═══════════════════════════════════════════════════════ --}}
{{-- ROW 1: 4 COMPACT DASHBOARD HERO CARDS                  --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
    {{-- Box 1: Period Net Sales (NAVY) --}}
    <div class="bg-[#0A2540] rounded-2xl p-4 sm:p-5 shadow-lg shadow-slate-300 text-center flex flex-col items-center justify-center">
        <div class="text-xs font-semibold text-blue-100 tracking-wide">Net Sales ({{ $rangeLabel }})</div>
        <div class="text-xl sm:text-2xl font-black text-white tabular-nums mt-1 leading-tight">
            PKR {{ number_format($periodStats['net_billed'], 0) }}
        </div>
        <div class="mt-1.5 text-[11px] font-semibold text-blue-200">
            Gross {{ number_format($periodStats['billed'], 0) }} − Returns {{ number_format($periodStats['returns'], 0) }}
        </div>
    </div>

    {{-- Box 2: Cash Collected (GREEN) --}}
    <div class="bg-[#00A651] rounded-2xl p-4 sm:p-5 shadow-lg shadow-green-200 text-center flex flex-col items-center justify-center">
        <div class="text-xs font-semibold text-green-100 tracking-wide">Collected (Paid)</div>
        <div class="text-xl sm:text-2xl font-black text-white tabular-nums mt-1 leading-tight">
            PKR {{ number_format($periodStats['paid'], 0) }}
        </div>
        <div class="mt-1.5 text-[11px] font-semibold text-green-100">
            {{ $periodStats['billed'] > 0 ? number_format($periodStats['paid'] / $periodStats['billed'] * 100, 1) : 0 }}% collection rate
        </div>
    </div>

    {{-- Box 3: Credit / Due (RED) --}}
    <div class="bg-[#E11D2E] rounded-2xl p-4 sm:p-5 shadow-lg shadow-red-200 text-center flex flex-col items-center justify-center">
        <div class="text-xs font-semibold text-red-100 tracking-wide">Outstanding Due</div>
        <div class="text-xl sm:text-2xl font-black text-white tabular-nums mt-1 leading-tight">
            PKR {{ number_format($periodStats['due'], 0) }}
        </div>
        <div class="mt-1.5 text-[11px] font-semibold text-red-100">
            {{ $periodStats['billed'] > 0 ? number_format($periodStats['due'] / $periodStats['billed'] * 100, 1) : 0 }}% unpaid in period
        </div>
    </div>

    {{-- Box 4: Invoices & Avg (WHITE) --}}
    <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-md text-center flex flex-col items-center justify-center">
        <div class="text-xs font-semibold text-slate-600 tracking-wide">Total Invoices</div>
        <div class="text-xl sm:text-2xl font-black text-[#0A2540] tabular-nums mt-1 leading-tight">
            {{ number_format($periodStats['invoices']) }}
        </div>
        <div class="mt-1.5 text-[11px] font-bold text-[#00A651]">
            Avg: PKR {{ number_format($periodStats['avg'], 0) }} / bill
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════ --}}
{{-- ROW 2: TODAY LIVE SNAPSHOT + TREND SPARKLINE            --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    {{-- Today's Live Snapshot --}}
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100">
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 bg-[#00A651] rounded-full animate-pulse"></span>
                    <span class="text-[11px] font-black text-[#0A2540] uppercase tracking-widest">Live Today Snapshot</span>
                </div>
                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-widest">{{ now()->format('d M Y') }}</span>
            </div>

            <div class="flex items-baseline gap-3 flex-wrap">
                <div class="text-3xl sm:text-4xl font-black {{ $todayStats['net'] < 0 ? 'text-[#E11D2E]' : 'text-[#0A2540]' }} tracking-tight leading-none tabular-nums">
                    PKR {{ number_format($todayStats['net'], 0) }}
                </div>
                <div class="text-xs font-semibold text-slate-500">
                    Net Today (Gross: {{ number_format($todayStats['billed'], 0) }} − Returns: {{ number_format($todayStats['returns'], 0) }})
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 divide-x divide-slate-100">
            <div class="p-4">
                <div class="text-[10px] font-black text-[#00A651] uppercase tracking-widest mb-1">Today Paid</div>
                <div class="text-base sm:text-lg font-black text-[#00A651] tabular-nums">{{ number_format($todayStats['paid'], 0) }}</div>
            </div>
            <div class="p-4">
                <div class="text-[10px] font-black text-[#E11D2E] uppercase tracking-widest mb-1">Today Due</div>
                <div class="text-base sm:text-lg font-black {{ $todayStats['due'] > 0 ? 'text-[#E11D2E]' : 'text-[#0A2540]' }} tabular-nums">{{ number_format($todayStats['due'], 0) }}</div>
            </div>
            <div class="p-4">
                <div class="text-[10px] font-black text-[#E11D2E] uppercase tracking-widest mb-1">Today Returns</div>
                <div class="text-base sm:text-lg font-black text-[#E11D2E] tabular-nums">{{ number_format($todayStats['returns'], 0) }}</div>
            </div>
            <div class="p-4">
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">Today Invoices</div>
                <div class="text-base sm:text-lg font-black text-[#0A2540] tabular-nums">{{ $todayStats['invoices'] }}</div>
            </div>
        </div>
    </div>

    {{-- Sparkline Card --}}
    <div class="bg-gradient-to-br from-[#0A2540] to-[#123A62] rounded-2xl overflow-hidden border-b-4 border-[#E11D2E] shadow-lg text-white">
        <div class="p-5 border-b border-white/15">
            <div class="text-[10px] font-black text-blue-200 uppercase tracking-widest">{{ $rangeLabel }}</div>
            <div class="text-2xl font-black text-white mt-1 tabular-nums">PKR {{ number_format($periodStats['billed'], 0) }}</div>
            <div class="text-xs font-semibold text-blue-200 mt-0.5">Gross Sales · {{ $periodStats['return_count'] }} returns</div>
        </div>

        <div class="p-5">
            <div class="text-[10px] font-black text-blue-200 uppercase tracking-widest mb-3">Recent Daily Bars</div>
            <div class="flex items-end gap-1.5 h-16">
                @php
                    $dayMax = collect($byDay)->max('billed') ?: 1;
                    $last7 = $byDay->take(-7);
                    $barCols = ['#00A651', '#E11D2E', '#60a5fa'];
                @endphp
                @forelse($last7 as $di => $day)
                    @php $h = $dayMax > 0 ? max(8, ($day->billed / $dayMax) * 100) : 8; @endphp
                    <div class="flex-1 flex flex-col items-center gap-1" title="Rs. {{ number_format($day->billed, 0) }}">
                        <div class="w-full rounded-t" style="height: {{ $h }}%; background: {{ $barCols[$di % count($barCols)] }};"></div>
                        <div class="text-[9px] text-blue-200 font-bold">{{ \Carbon\Carbon::parse($day->d)->format('d') }}</div>
                    </div>
                @empty
                    <div class="w-full text-center text-xs text-blue-200 py-4">No trend data</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════ --}}
{{-- BREAKDOWNS — Customers + Drivers                        --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

    {{-- Top Customers --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="h-1 bg-gradient-to-r from-[#0A2540] to-[#E11D2E]"></div>
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-black text-sm text-[#0A2540]">Top Customers</h3>
            <span class="text-[10px] font-black text-slate-500 uppercase tracking-widest">{{ $byCustomer->count() }} ranked</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                        <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase tracking-widest w-12">#</th>
                        <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase tracking-widest">Customer</th>
                        <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Bills</th>
                        <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Billed</th>
                        <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Due</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($byCustomer as $i => $row)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-4 py-3 text-xs font-black text-[#0A2540] tabular-nums">{{ $i + 1 }}</td>
                            <td class="px-4 py-3 text-sm font-bold text-[#0A2540]">{{ $row->customer->name ?? 'Walk-in' }}</td>
                            <td class="px-4 py-3 text-sm text-right text-slate-500 font-semibold tabular-nums">{{ $row->invoices }}</td>
                            <td class="px-4 py-3 text-sm text-right font-black text-[#00A651] tabular-nums">{{ number_format($row->billed, 0) }}</td>
                            <td class="px-4 py-3 text-sm text-right font-black tabular-nums {{ $row->due > 0 ? 'text-[#E11D2E]' : 'text-gray-400' }}">{{ number_format($row->due, 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-12 text-center text-xs font-bold text-gray-400 uppercase tracking-widest">No customers in this period</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Top Drivers --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="h-1 bg-gradient-to-r from-[#00A651] to-[#0A2540]"></div>
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-black text-sm text-[#0A2540]">Top Drivers</h3>
            <span class="text-[10px] font-black text-slate-500 uppercase tracking-widest">{{ $byDriver->count() }} ranked</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                        <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase tracking-widest w-12">#</th>
                        <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase tracking-widest">Driver</th>
                        <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Bills</th>
                        <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Billed</th>
                        <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Due</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($byDriver as $i => $row)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-4 py-3 text-xs font-black text-[#0A2540] tabular-nums">{{ $i + 1 }}</td>
                            <td class="px-4 py-3 text-sm font-bold text-[#0A2540]">{{ $row->driver->name ?? 'Unknown' }}</td>
                            <td class="px-4 py-3 text-sm text-right text-slate-500 font-semibold tabular-nums">{{ $row->invoices }}</td>
                            <td class="px-4 py-3 text-sm text-right font-black text-[#00A651] tabular-nums">{{ number_format($row->billed, 0) }}</td>
                            <td class="px-4 py-3 text-sm text-right font-black tabular-nums {{ $row->due > 0 ? 'text-[#E11D2E]' : 'text-gray-400' }}">{{ number_format($row->due, 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-12 text-center text-xs font-bold text-gray-400 uppercase tracking-widest">No driver sales in this period</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════ --}}
{{-- TOP PRODUCTS + PAYMENT METHODS                          --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

    {{-- Top Products --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="h-1 bg-gradient-to-r from-[#0A2540] to-[#00A651]"></div>
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-black text-sm text-[#0A2540]">Top Products</h3>
            <span class="text-[10px] font-black text-slate-500 uppercase tracking-widest">{{ $byProduct->count() }} ranked</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                        <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase tracking-widest w-12">#</th>
                        <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase tracking-widest">Product</th>
                        <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Qty Sold</th>
                        <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($byProduct as $i => $row)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-4 py-3 text-xs font-black text-[#0A2540] tabular-nums">{{ $i + 1 }}</td>
                            <td class="px-4 py-3 text-sm font-bold text-[#0A2540]">{{ $row->product->name ?? 'Unknown' }}</td>
                            <td class="px-4 py-3 text-sm text-right text-slate-600 font-semibold tabular-nums">{{ number_format($row->qty, 2) }}</td>
                            <td class="px-4 py-3 text-sm text-right font-black text-[#00A651] tabular-nums">{{ number_format($row->revenue, 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-12 text-center text-xs font-bold text-gray-400 uppercase tracking-widest">No products sold in this period</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Payment Methods --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="h-1 bg-gradient-to-r from-[#E11D2E] to-[#0A2540]"></div>
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-black text-sm text-[#0A2540]">Payment Methods</h3>
            <span class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Breakdown</span>
        </div>
        <div class="overflow-x-auto">
            @php $totalBilled = $byPayment->sum('billed'); @endphp
            <table class="w-full">
                <thead>
                    <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                        <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase tracking-widest">Method</th>
                        <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Bills</th>
                        <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Billed</th>
                        <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Share</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($byPayment as $row)
                        @php
                            $pct = $totalBilled > 0 ? ($row->billed / $totalBilled * 100) : 0;
                            $badge = match ($row->payment_type) {
                                'cash' => 'bg-green-50 text-[#00A651] border border-green-200',
                                'credit' => 'bg-red-50 text-[#E11D2E] border border-red-200',
                                default => 'bg-blue-50 text-[#0A2540] border border-slate-200',
                            };
                            $barCol = match ($row->payment_type) {
                                'cash' => '#00A651',
                                'credit' => '#E11D2E',
                                default => '#0A2540',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center {{ $badge }} text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded-full">
                                    {{ $row->payment_type ?? '—' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-right text-slate-500 font-semibold tabular-nums">{{ $row->invoices }}</td>
                            <td class="px-4 py-3 text-sm text-right font-black text-[#0A2540] tabular-nums">{{ number_format($row->billed, 0) }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <div class="w-14 h-2 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full" style="width: {{ $pct }}%; background: {{ $barCol }};"></div>
                                    </div>
                                    <span class="text-xs font-black text-[#0A2540] tabular-nums w-10 text-right">{{ number_format($pct, 0) }}%</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-12 text-center text-xs font-bold text-gray-400 uppercase tracking-widest">No sales in this period</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════ --}}
{{-- DAILY BREAKDOWN                                         --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
    <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between">
        <h3 class="font-black text-sm text-[#0A2540]">Daily Breakdown</h3>
        <span class="text-[10px] font-black text-slate-500 uppercase tracking-widest">{{ $byDay->count() }} {{ $byDay->count() === 1 ? 'day' : 'days' }}</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                    <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase tracking-widest">Date</th>
                    <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Invoices</th>
                    <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Billed</th>
                    <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Paid</th>
                    <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Due</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($byDay as $row)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="px-4 py-3 text-sm font-bold text-[#0A2540]">
                            <span class="text-[10px] font-black text-[#E11D2E] uppercase tracking-widest mr-2">{{ \Carbon\Carbon::parse($row->d)->format('D') }}</span>
                            {{ \Carbon\Carbon::parse($row->d)->format('d M Y') }}
                        </td>
                        <td class="px-4 py-3 text-sm text-right text-slate-500 font-semibold tabular-nums">{{ $row->invoices }}</td>
                        <td class="px-4 py-3 text-sm text-right font-black text-[#0A2540] tabular-nums">{{ number_format($row->billed, 0) }}</td>
                        <td class="px-4 py-3 text-sm text-right font-black text-[#00A651] tabular-nums">{{ number_format($row->paid, 0) }}</td>
                        <td class="px-4 py-3 text-sm text-right font-black tabular-nums {{ $row->due > 0 ? 'text-[#E11D2E]' : 'text-gray-400' }}">
                            {{ number_format($row->due, 0) }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-12 text-center text-xs font-bold text-gray-400 uppercase tracking-widest">No sales in this period</td></tr>
                @endforelse
            </tbody>
            @if($byDay->count() > 0)
                <tfoot>
                    <tr class="bg-slate-50 border-t-2 border-[#0A2540]">
                        <td class="px-4 py-3.5 font-black uppercase text-[10px] tracking-widest text-[#0A2540]">Grand Total</td>
                        <td class="px-4 py-3.5 text-right font-black text-[#0A2540] tabular-nums">{{ $periodStats['invoices'] }}</td>
                        <td class="px-4 py-3.5 text-right font-black text-[#0A2540] tabular-nums">PKR {{ number_format($periodStats['billed'], 0) }}</td>
                        <td class="px-4 py-3.5 text-right font-black text-[#00A651] tabular-nums">PKR {{ number_format($periodStats['paid'], 0) }}</td>
                        <td class="px-4 py-3.5 text-right font-black text-[#E11D2E] tabular-nums">PKR {{ number_format($periodStats['due'], 0) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

<div class="text-center text-[10px] font-semibold text-slate-500 uppercase tracking-widest pt-2">
    Generated {{ now()->format('d M Y · H:i') }} · {{ $rangeLabel }}
</div>

{{-- Synced Hidden Print Area (updates with AJAX filter!) --}}
<div id="print-report-area" data-range-label="{{ $rangeLabel }}" style="display:none;">
    @include('reports.sales.print_partial')
</div>
