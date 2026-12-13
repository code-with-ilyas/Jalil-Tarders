{{-- Stock Reports Grid — Dashboard Theme Partial (for AJAX) --}}
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
    @forelse($reports as $report)
        <div data-report-card class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-md hover:shadow-xl hover:border-[#0A2540] transition-all duration-300 group">

            {{-- Header — Navy with Crimson Accent --}}
            <div class="bg-[#0A2540] border-b-2 border-[#E11D2E] p-4 relative overflow-hidden">
                <div class="relative flex items-center justify-between">
                    <div class="font-black text-lg text-white group-hover:text-blue-200 transition-colors">{{ $report->monthLabel() }}</div>
                    <span class="inline-flex items-center gap-1 bg-white/15 text-white text-[9px] font-black px-2.5 py-0.5 rounded-full uppercase tracking-wider border border-white/25">
                        <span class="w-1.5 h-1.5 bg-[#00A651] rounded-full"></span>
                        Finalized
                    </span>
                </div>
                <div class="relative text-xs text-blue-200 mt-1 font-mono">{{ $report->report_no }}</div>
            </div>

            {{-- Totals --}}
            <div class="p-4 space-y-2">
                <div class="flex justify-between text-sm">
                    <span class="text-slate-500 font-semibold">Opening</span>
                    <span class="font-bold text-[#0A2540] tabular-nums">{{ number_format($report->total_opening, 2) }}</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-slate-500 font-semibold">Stock In</span>
                    <span class="font-bold text-[#00A651] tabular-nums">+{{ number_format($report->total_in, 2) }}</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-slate-500 font-semibold">Stock Out</span>
                    <span class="font-bold text-[#E11D2E] tabular-nums">-{{ number_format($report->total_out, 2) }}</span>
                </div>
                <div class="flex justify-between text-sm border-t border-slate-200 pt-2 mt-2">
                    <span class="text-[#0A2540] font-black">Closing Units</span>
                    <span class="font-black text-[#0A2540] tabular-nums">{{ number_format($report->total_closing, 2) }}</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-slate-500 font-semibold">Closing Value</span>
                    <span class="font-black text-[#00A651] tabular-nums">Rs. {{ number_format($report->total_value, 2) }}</span>
                </div>
            </div>

            {{-- Lens buttons --}}
            <div class="border-t border-slate-200 bg-slate-50 p-3 space-y-2">
                <div class="grid grid-cols-3 gap-1.5">
                    <a href="{{ route('reports.stock.show.lens', [$report->month, 'combined']) }}"
                       class="text-center text-[10px] font-black py-2 rounded-lg bg-[#0A2540] text-white hover:bg-[#123A62] transition">
                        Combined
                    </a>
                    <a href="{{ route('reports.stock.show.lens', [$report->month, 'shops']) }}"
                       class="text-center text-[10px] font-black py-2 rounded-lg bg-green-50 text-[#00A651] border border-green-200 hover:bg-[#00A651] hover:text-white transition">
                        Shops
                    </a>
                    <a href="{{ route('reports.stock.show.lens', [$report->month, 'vehicles']) }}"
                       class="text-center text-[10px] font-black py-2 rounded-lg bg-red-50 text-[#E11D2E] border border-red-200 hover:bg-[#E11D2E] hover:text-white transition">
                        Vehicles
                    </a>
                </div>

                {{-- PDF download row --}}
                <div class="flex items-center justify-between text-[10px] pt-1">
                    <span class="text-slate-500 font-black uppercase tracking-wider">PDF Export:</span>
                    <div class="flex gap-1">
                        <a href="{{ route('reports.stock.pdf', [$report->month, 'combined']) }}"
                           class="px-2.5 py-1 rounded-md bg-white text-[#0A2540] border border-slate-200 hover:bg-[#0A2540] hover:text-white font-black transition">
                            All
                        </a>
                        <a href="{{ route('reports.stock.pdf', [$report->month, 'shops']) }}"
                           class="px-2.5 py-1 rounded-md bg-white text-[#00A651] border border-green-200 hover:bg-[#00A651] hover:text-white font-black transition">
                            Shops
                        </a>
                        <a href="{{ route('reports.stock.pdf', [$report->month, 'vehicles']) }}"
                           class="px-2.5 py-1 rounded-md bg-white text-[#E11D2E] border border-red-200 hover:bg-[#E11D2E] hover:text-white font-black transition">
                            Veh.
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-12 text-center shadow-lg">
            <div class="w-20 h-20 mx-auto mb-4 rounded-full bg-slate-100 flex items-center justify-center">
                <span class="text-4xl">📊</span>
            </div>
            <div class="text-lg font-black text-[#0A2540]">No finalized reports found</div>
            <p class="text-sm text-slate-500 mt-1">
                @if(request('search'))
                    Try a different search or clear filters.
                @else
                    The first report will auto-generate on the 1st of next month.
                @endif
            </p>
            <p class="text-xs text-slate-400 mt-3">
                For historical months, run: <code class="bg-slate-100 px-2 py-1 rounded text-[#0A2540] font-mono">php artisan stock:generate-monthly-report --all</code>
            </p>
        </div>
    @endforelse

    {{-- Pagination --}}
    @if($reports->hasPages())
        <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            {{ $reports->links() }}
        </div>
    @endif
</div>
