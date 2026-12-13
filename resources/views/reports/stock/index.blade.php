<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Stock Reports</h2>
                <p class="text-sm text-slate-500 mt-1">Auto-generated month-end stock snapshots &amp; live preview</p>
            </div>
            <a href="{{ route('stocks.index') }}"
               class="inline-flex items-center gap-2 bg-[#0A2540] hover:bg-[#123A62] text-white px-5 py-2.5 rounded-xl font-black text-xs sm:text-sm transition shadow-md">
                Manage Live Stock →
            </a>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl" x-data="liveReportsSearch()" x-init="init()">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-xl font-semibold text-sm flex items-start gap-2.5 shadow-sm">
                <svg class="w-5 h-5 shrink-0 text-[#00A651]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- Current Month Preview (Live Dashboard Hero Style) --}}
        @if($currentPreview)
            <div class="bg-gradient-to-br from-[#0A2540] to-[#123A62] rounded-2xl border-b-4 border-[#E11D2E] shadow-xl p-5 sm:p-6 text-white">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                    <div>
                        <div class="inline-flex items-center gap-1.5 bg-white/15 text-white text-[10px] font-black uppercase tracking-widest px-3 py-1 rounded-full border border-white/20">
                            <span class="w-2 h-2 bg-[#00A651] rounded-full animate-pulse"></span>
                            In Progress · Live Preview
                        </div>
                        <div class="text-2xl sm:text-3xl font-black text-white mt-2.5">{{ $currentPreview->monthLabel }}</div>
                        <div class="text-xs sm:text-sm text-blue-200 mt-1 font-medium">
                            Auto-closes on the 1st of next month at 00:05 · {{ $currentPreview->totals['products'] }} product-location entries
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 shrink-0">
                        <div class="rounded-xl px-4 py-3 text-center" style="background: rgba(255,255,255,0.10); border: 1px solid rgba(255,255,255,0.18);">
                            <div class="text-[10px] font-bold uppercase tracking-widest text-blue-200">In Qty</div>
                            <div class="text-base sm:text-lg font-black text-[#00E07A] tabular-nums mt-0.5">+{{ number_format($currentPreview->totals['in'], 0) }}</div>
                        </div>
                        <div class="rounded-xl px-4 py-3 text-center" style="background: rgba(255,255,255,0.10); border: 1px solid rgba(255,255,255,0.18);">
                            <div class="text-[10px] font-bold uppercase tracking-widest text-blue-200">Out Qty</div>
                            <div class="text-base sm:text-lg font-black text-red-300 tabular-nums mt-0.5">-{{ number_format($currentPreview->totals['out'], 0) }}</div>
                        </div>
                        <div class="rounded-xl px-4 py-3 text-center" style="background: rgba(255,255,255,0.10); border: 1px solid rgba(255,255,255,0.18);">
                            <div class="text-[10px] font-bold uppercase tracking-widest text-blue-200">Closing Units</div>
                            <div class="text-base sm:text-lg font-black text-white tabular-nums mt-0.5">{{ number_format($currentPreview->totals['closing'], 1) }}</div>
                        </div>
                        <div class="rounded-xl px-4 py-3 text-center" style="background: rgba(0,166,81,0.22); border: 1px solid rgba(0,166,81,0.45);">
                            <div class="text-[10px] font-bold uppercase tracking-widest text-green-100">Est. Value</div>
                            <div class="text-base sm:text-lg font-black text-white tabular-nums mt-0.5">Rs. {{ number_format($currentPreview->totals['value'], 0) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- LIVE SEARCH BAR --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>

            <div class="p-4 sm:p-5">
                <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-[#0A2540]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </span>
                    <input type="text"
                           x-model="search"
                           @input.debounce.300ms="doSearch()"
                           placeholder="Search by report month or report number... (e.g. Nov, 2026, RPT-001)"
                           class="w-full pl-12 pr-12 py-3.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">

                    {{-- Loading Spinner --}}
                    <span x-show="loading" class="absolute right-4 top-1/2 -translate-y-1/2 text-[#E11D2E]" style="display: none;">
                        <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </span>

                    {{-- Clear Button --}}
                    <button x-show="search.length > 0"
                            @click="search = ''; doSearch()"
                            type="button"
                            class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-[#E11D2E] transition"
                            style="display: none;">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                {{-- Result count --}}
                <div x-show="search.length > 0" class="mt-2 text-xs text-slate-500 font-semibold" style="display: none;">
                    <span x-text="resultCount"></span> result(s) found
                    <span> for "<span x-text="search" class="text-[#0A2540] font-bold"></span>"</span>
                </div>
            </div>
        </div>

        {{-- RESULTS AREA — re-rendered by AJAX --}}
        <div id="reports-results" :class="loading ? 'opacity-50' : 'opacity-100'" class="transition-opacity duration-200">
            @include('reports.stock.partials.grid', ['reports' => $reports])
        </div>

    </div>

    <script>
        function liveReportsSearch() {
            return {
                search: '',
                loading: false,
                resultCount: 0,
                timer: null,

                init() {
                    const params = new URLSearchParams(window.location.search);
                    this.search = params.get('search') || '';
                    this.updateCount();
                },

                doSearch() {
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => this.performSearch(), 250);
                },

                async performSearch() {
                    this.loading = true;

                    const params = new URLSearchParams();
                    if (this.search) params.set('search', this.search);

                    try {
                        const url = `{{ route('reports.stock.index') }}?${params.toString()}&ajax=1`;
                        const response = await fetch(url, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });

                        if (!response.ok) throw new Error('Network error');

                        const html = await response.text();
                        document.getElementById('reports-results').innerHTML = html;
                        this.updateCount();

                        const newUrl = params.toString() ? `?${params.toString()}` : window.location.pathname;
                        window.history.replaceState({}, '', newUrl);

                    } catch (error) {
                        console.error('Search failed:', error);
                    } finally {
                        this.loading = false;
                    }
                },

                updateCount() {
                    const cards = document.querySelectorAll('#reports-results [data-report-card]');
                    this.resultCount = cards.length;
                }
            }
        }
    </script>
</x-app-layout>
