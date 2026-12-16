<div id="profit-content-wrap" data-range-label="{{ $rangeLabel }}" class="space-y-5">
    @php
        $short = function ($v) {
            $v = (float) $v;
            if (abs($v) >= 1000000) return rtrim(rtrim(number_format($v / 1000000, 1), '0'), '.') . 'M';
            if (abs($v) >= 1000)    return rtrim(rtrim(number_format($v / 1000, 1), '0'), '.') . 'K';
            return number_format($v, 0);
        };

        $W = 780; $H = 240; $pl = 52; $pr = 12; $pt = 14; $pb = 30;
        $n   = count($trend);
        $max = max($trendMax, 1);
        $xs  = fn ($i) => $pl + ($n > 1 ? $i * ($W - $pl - $pr) / ($n - 1) : ($W - $pl - $pr) / 2);
        $ys  = fn ($v) => $H - $pb - (max(0, $v) / $max) * ($H - $pt - $pb);

        $revPts = $cogsPts = $netPts = [];
        foreach ($trend as $i => $p) {
            $revPts[]  = round($xs($i), 1) . ',' . round($ys($p['revenue']), 1);
            $cogsPts[] = round($xs($i), 1) . ',' . round($ys($p['cogs']), 1);
            $netPts[]  = round($xs($i), 1) . ',' . round($ys(max(0, $p['net'])), 1);
        }
        $xStep = max(1, (int) ceil($n / 10));

        $barColors = ['#E11D2E', '#0A2540', '#00A651', '#FF8A00', '#123A62'];
    @endphp

    {{-- ═════════════ ROW 1: 4 COMPACT DASHBOARD HERO BOXES ═════════════ --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
        {{-- Box 1: Net Revenue (NAVY) --}}
        <div class="bg-[#0A2540] rounded-2xl p-4 sm:p-5 shadow-lg shadow-slate-300 text-center flex flex-col items-center justify-center">
            <div class="text-xs font-semibold text-blue-100 tracking-wide">Net Sales Revenue</div>
            <div class="text-xl sm:text-2xl font-black text-white tabular-nums mt-1">
                PKR {{ number_format($revenue, 0) }}
            </div>
            <div class="mt-1.5 text-[11px] font-semibold text-blue-200">
                {{ $saleCount }} sales · {{ $returnCount ?? 0 }} returns
            </div>
        </div>

        {{-- Box 2: COGS + Expenses (RED) --}}
        <div class="bg-[#E11D2E] rounded-2xl p-4 sm:p-5 shadow-lg shadow-red-200 text-center flex flex-col items-center justify-center">
            <div class="text-xs font-semibold text-red-100 tracking-wide">COGS + Expenses</div>
            <div class="text-xl sm:text-2xl font-black text-white tabular-nums mt-1">
                PKR {{ number_format($cogs + $opex, 0) }}
            </div>
            <div class="mt-1.5 text-[11px] font-semibold text-red-100">
                COGS {{ number_format($cogs, 0) }} · Exp {{ number_format($opex, 0) }}
            </div>
        </div>

        {{-- Box 3: Gross Profit (GREEN / RED) --}}
        <div class="{{ $grossProfit >= 0 ? 'bg-[#00A651] shadow-green-200' : 'bg-[#B80A1A] shadow-red-200' }} rounded-2xl p-4 sm:p-5 shadow-lg text-center flex flex-col items-center justify-center">
            <div class="text-xs font-semibold text-white/90 tracking-wide">Gross Profit</div>
            <div class="text-xl sm:text-2xl font-black text-white tabular-nums mt-1">
                PKR {{ number_format($grossProfit, 0) }}
            </div>
            <div class="mt-1.5 text-[11px] font-semibold text-white/90">
                {{ number_format($grossMargin, 1) }}% margin
            </div>
        </div>

        {{-- Box 4: Net Profit (WHITE) --}}
        <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-md text-center flex flex-col items-center justify-center">
            <div class="text-xs font-semibold text-slate-600 tracking-wide">Net Profit / (Loss)</div>
            <div class="text-xl sm:text-2xl font-black {{ $netProfit >= 0 ? 'text-[#00A651]' : 'text-[#E11D2E]' }} tabular-nums mt-1">
                PKR {{ number_format($netProfit, 0) }}
            </div>
            <div class="mt-1.5 text-[11px] font-bold {{ $netProfit >= 0 ? 'text-[#00A651]' : 'text-[#E11D2E]' }}">
                {{ number_format($netMargin, 1) }}% net margin
            </div>
        </div>
    </div>

    {{-- ═════════════ P&L STATEMENT + TREND CHART SPLIT ═════════════ --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">

        {{-- P&L Statement --}}
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#E11D2E] to-[#00A651]"></div>
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-black text-base text-[#0A2540]">Profit &amp; Loss Statement</h3>
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">{{ $saleCount }} sales</span>
            </div>

            <div class="p-5 space-y-1.5">
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <span class="text-sm font-bold text-[#0A2540]">Gross Sales</span>
                    <span class="text-sm font-black text-[#0A2540] tabular-nums">PKR {{ number_format($grossRevenue ?? $revenue, 0) }}</span>
                </div>

                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <span class="text-sm font-semibold text-slate-600 pl-3">− Sale Returns ({{ $returnCount ?? 0 }})</span>
                    <span class="text-sm font-black text-[#E11D2E] tabular-nums">PKR {{ number_format($returnsAmount ?? 0, 0) }}</span>
                </div>

                <div class="flex items-center justify-between py-2 border-b border-slate-100 bg-blue-50 rounded-lg px-3">
                    <span class="text-sm font-black text-[#0A2540]">= Net Revenue</span>
                    <span class="text-sm font-black text-[#0A2540] tabular-nums">PKR {{ number_format($revenue, 0) }}</span>
                </div>

                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <span class="text-sm font-semibold text-slate-600 pl-3">− Cost of Goods Sold (Sold Items Cost)</span>
                    <div class="text-right">
                        <div class="text-sm font-black text-[#E11D2E] tabular-nums">PKR {{ number_format($cogs, 0) }}</div>
                        <div class="text-[10px] text-slate-400">{{ number_format($cogsRatio, 1) }}% of net sales</div>
                    </div>
                </div>

                <div class="flex items-center justify-between py-2.5 bg-green-50 rounded-lg px-3">
                    <span class="text-sm font-black text-[#00A651]">= Gross Profit</span>
                    <div class="text-right">
                        <div class="text-sm font-black {{ $grossProfit >= 0 ? 'text-[#00A651]' : 'text-[#E11D2E]' }} tabular-nums">PKR {{ number_format($grossProfit, 0) }}</div>
                        <div class="text-[10px] font-bold text-[#00A651]">{{ number_format($grossMargin, 1) }}% margin</div>
                    </div>
                </div>

                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <span class="text-sm font-semibold text-slate-600 pl-3">− Operating Expenses</span>
                    <div class="text-right">
                        <div class="text-sm font-black text-[#E11D2E] tabular-nums">PKR {{ number_format($opex, 0) }}</div>
                        <div class="text-[10px] text-slate-400">{{ number_format($opexRatio, 1) }}% of net sales</div>
                    </div>
                </div>

                <div class="flex items-center justify-between py-3 {{ $netProfit >= 0 ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200' }} rounded-xl px-3.5 mt-2 border-2">
                    <span class="text-base font-black {{ $netProfit >= 0 ? 'text-[#00A651]' : 'text-[#E11D2E]' }}">= Net Profit</span>
                    <div class="text-right">
                        <div class="text-lg font-black tabular-nums {{ $netProfit >= 0 ? 'text-[#00A651]' : 'text-[#E11D2E]' }}">
                            PKR {{ number_format($netProfit, 0) }}
                        </div>
                        <div class="text-[10px] font-bold {{ $netProfit >= 0 ? 'text-[#00A651]' : 'text-[#E11D2E]' }}">
                            {{ number_format($netMargin, 1) }}% net margin
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Trend Chart --}}
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between flex-wrap gap-2">
                <div>
                    <h3 class="font-black text-base text-[#0A2540]">Daily Profit Trend</h3>
                    <div class="text-xs text-slate-500 font-medium">Net Revenue vs COGS vs Net Profit</div>
                </div>
                <div class="flex items-center gap-4 text-xs font-bold text-[#0A2540]">
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#0A2540] inline-block"></span>Net Rev</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#E11D2E] inline-block"></span>COGS</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#00A651] inline-block"></span>Net Profit</span>
                </div>
            </div>

            <div class="p-4">
                <svg viewBox="0 0 {{ $W }} {{ $H }}" class="w-full h-auto" role="img" aria-label="Profit trend">
                    @for($g = 0; $g <= 4; $g++)
                        @php $gy = $H - $pb - ($g / 4) * ($H - $pt - $pb); @endphp
                        <line x1="{{ $pl }}" x2="{{ $W - $pr }}" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#e2e8f0" stroke-width="1"/>
                        <text x="{{ $pl - 6 }}" y="{{ $gy + 3 }}" text-anchor="end" font-size="10" fill="#94a3b8">{{ $short($max * $g / 4) }}</text>
                    @endfor

                    <polyline points="{{ implode(' ', $revPts) }}"  fill="none" stroke="#0A2540" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round"/>
                    <polyline points="{{ implode(' ', $cogsPts) }}" fill="none" stroke="#E11D2E" stroke-width="2" stroke-dasharray="5 3" stroke-linejoin="round" stroke-linecap="round"/>
                    <polyline points="{{ implode(' ', $netPts) }}"  fill="none" stroke="#00A651" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round"/>

                    @foreach($trend as $i => $p)
                        <circle cx="{{ round($xs($i), 1) }}" cy="{{ round($ys($p['revenue']), 1) }}" r="3.5" fill="#0A2540" stroke="#fff" stroke-width="1.5">
                            <title>{{ $p['date'] }} — Net Rev PKR {{ number_format($p['revenue'], 0) }} · COGS PKR {{ number_format($p['cogs'], 0) }} · Net PKR {{ number_format($p['net'], 0) }}</title>
                        </circle>
                        @if($i % $xStep === 0)
                            <text x="{{ round($xs($i), 1) }}" y="{{ $H - 8 }}" text-anchor="middle" font-size="10" fill="#64748b">{{ $p['date'] }}</text>
                        @endif
                    @endforeach
                </svg>
            </div>
        </div>
    </div>

    {{-- ═════════════ EXPENSE BREAKDOWN + TOP PROFITABLE PRODUCTS ═════════════ --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">

        {{-- Expense Breakdown --}}
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-black text-base text-[#0A2540]">Expense Breakdown</h3>
                <a href="{{ route('expenses.index') }}" class="text-xs font-bold text-[#E11D2E] hover:underline">Manage →</a>
            </div>

            <div class="p-5">
                @if(count($expenseBreakdown))
                    @php $eMax = max(array_column($expenseBreakdown, 'value') ?: [1]) ?: 1; @endphp
                    <div class="space-y-3.5">
                        @foreach($expenseBreakdown as $i => $e)
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-xs sm:text-sm font-bold text-[#0A2540]">{{ $e['name'] }}</span>
                                    <span class="text-xs sm:text-sm font-black text-[#E11D2E] tabular-nums">PKR {{ number_format($e['value'], 0) }}</span>
                                </div>
                                <div class="h-3 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full" style="width: {{ max(4, ($e['value'] / $eMax) * 100) }}%; background: {{ $barColors[$i % count($barColors)] }};"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-10 text-center text-xs font-bold text-gray-400 uppercase tracking-widest">No expenses in this period</div>
                @endif
            </div>
        </div>

        {{-- Top Profitable Products --}}
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200">
                <h3 class="font-black text-base text-[#0A2540]">Top Profitable Products</h3>
                <div class="text-xs text-slate-500 font-medium">Ranked by product contribution (Revenue vs Purchase Cost)</div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                            <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase tracking-widest">#</th>
                            <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase tracking-widest">Product</th>
                            <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Revenue</th>
                            <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Cost</th>
                            <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Profit</th>
                            <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Margin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($topProducts as $p)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-4 py-3 text-xs font-black text-[#0A2540] tabular-nums">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3 text-sm font-bold text-[#0A2540]">{{ $p['name'] }}</td>
                                <td class="px-4 py-3 text-right text-sm font-black text-[#0A2540] tabular-nums">{{ number_format($p['revenue'], 0) }}</td>
                                <td class="px-4 py-3 text-right text-sm font-black text-[#E11D2E] tabular-nums">{{ number_format($p['cost'], 0) }}</td>
                                <td class="px-4 py-3 text-right text-sm font-black tabular-nums {{ $p['profit'] >= 0 ? 'text-[#00A651]' : 'text-[#E11D2E]' }}">{{ number_format($p['profit'], 0) }}</td>
                                <td class="px-4 py-3 text-right text-xs font-black tabular-nums {{ $p['margin'] >= 0 ? 'text-[#00A651]' : 'text-[#E11D2E]' }}">{{ number_format($p['margin'], 1) }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-12 text-center text-xs font-bold text-gray-400 uppercase tracking-widest">No product-level data for this period</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ═════════════ FOOTNOTE ═════════════ --}}
    <div class="bg-white border border-slate-200 rounded-xl px-5 py-3.5 shadow-sm">
        <div class="flex items-start gap-3">
            <svg class="w-5 h-5 text-[#0A2540] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <div class="text-xs text-slate-600 leading-relaxed">
                <strong class="text-[#0A2540]">Calculation Formula:</strong>
                Net Revenue = Gross Sales − Sale Returns · COGS = sold items ki cost (Cost Price, warna purchase average) · Operating Expenses = Expenses in range.
                All numbers automatically reconcile with Sales, Returns, Products Cost Price, Purchases, and Expenses modules.
            </div>
        </div>
    </div>
</div>
