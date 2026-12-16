<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Profit Report (P&amp;L)</h2>
                <p id="profit-range-subtitle" class="text-xs sm:text-sm text-slate-500 font-medium mt-0.5">
                    Auto-computed revenue, returns, COGS &amp; operating expenses · {{ $rangeLabel }}
                </p>
            </div>
            <a href="{{ route('dashboard') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#0A2540] hover:bg-[#123A62] text-white rounded-xl font-bold text-xs sm:text-sm transition shadow-md">
                ← Dashboard
            </a>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl" x-data="liveProfitReport()" x-init="init()">

        {{-- ═════════════ LIVE FILTER BAR (No Apply Button) ═════════════ --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-[#E11D2E]"></span>
                <div class="text-xs sm:text-sm font-bold text-[#0A2540]">
                    Period: <span id="profit-period-label" class="text-[#E11D2E] font-black">{{ $rangeLabel }}</span>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">From</label>
                <input type="date" x-model="fromDate" @change="selectCustom()"
                       class="text-xs font-semibold border border-slate-200 bg-slate-50 text-[#0A2540] rounded-lg px-2.5 py-1.5 focus:bg-white focus:border-[#E11D2E]">
                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">To</label>
                <input type="date" x-model="toDate" @change="selectCustom()"
                       class="text-xs font-semibold border border-slate-200 bg-slate-50 text-[#0A2540] rounded-lg px-2.5 py-1.5 focus:bg-white focus:border-[#E11D2E]">

                @foreach(['today' => 'Today', 'week' => 'Week', 'month' => 'Month'] as $key => $label)
                    <button type="button"
                            @click="selectPreset('{{ $key }}')"
                            :class="preset === '{{ $key }}'
                                ? 'bg-[#E11D2E] text-white border-[#E11D2E] shadow-sm'
                                : 'bg-white text-slate-600 border-slate-200 hover:bg-red-50 hover:border-[#E11D2E]'"
                            class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition">
                        {{ $label }}
                    </button>
                @endforeach

                <a :href="exportUrl('pdf')"
                   class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-[#E11D2E] hover:bg-[#B80A1A] text-white rounded-full font-bold text-xs transition shadow-sm">
                    PDF
                </a>
                <a :href="exportUrl('print')" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-[#00A651] hover:bg-[#007A3D] text-white rounded-full font-bold text-xs transition shadow-sm">
                    Print
                </a>

                <span x-show="loading" style="display: none;" class="inline-flex items-center gap-1 text-xs font-black text-[#E11D2E]">
                    <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Loading
                </span>
            </div>
        </div>

        {{-- LIVE RESULTS CONTAINER --}}
        <div id="profit-report-results" :class="loading ? 'opacity-50' : 'opacity-100'" class="transition-opacity duration-200">
            @include('reports.profit.partials.content')
        </div>

    </div>

    <script>
        function liveProfitReport() {
            return {
                preset: '{{ $preset }}',
                fromDate: '{{ $from->toDateString() }}',
                toDate: '{{ $to->toDateString() }}',
                loading: false,
                timer: null,

                init() {},

                exportUrl(kind) {
                    const params = new URLSearchParams();
                    if (this.preset === 'custom') {
                        if (this.fromDate) params.set('from', this.fromDate);
                        if (this.toDate) params.set('to', this.toDate);
                    } else {
                        params.set('range', this.preset);
                    }
                    const base = kind === 'pdf' ? '{{ route('reports.profit.pdf') }}' : '{{ route('reports.profit.print') }}';
                    return base + '?' + params.toString();
                },

                selectPreset(key) {
                    this.preset = key;
                    clearTimeout(this.timer);
                    this.performSearch(false);
                },

                selectCustom() {
                    this.preset = 'custom';
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => this.performSearch(true), 200);
                },

                async performSearch(useDates) {
                    this.loading = true;

                    const params = new URLSearchParams();
                    if (useDates || this.preset === 'custom') {
                        if (this.fromDate) params.set('from', this.fromDate);
                        if (this.toDate) params.set('to', this.toDate);
                    } else {
                        params.set('range', this.preset);
                    }

                    try {
                        const url = `{{ route('reports.profit.index') }}?${params.toString()}&ajax=1`;
                        const response = await fetch(url, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });

                        if (!response.ok) throw new Error('HTTP ' + response.status);

                        const html = await response.text();
                        const container = document.getElementById('profit-report-results');
                        container.innerHTML = html;

                        const wrap = container.querySelector('#profit-content-wrap');
                        if (wrap && wrap.dataset.rangeLabel) {
                            const lbl = document.getElementById('profit-period-label');
                            const sub = document.getElementById('profit-range-subtitle');
                            if (lbl) lbl.textContent = wrap.dataset.rangeLabel;
                            if (sub) sub.textContent = 'Auto-computed revenue, returns, COGS & operating expenses · ' + wrap.dataset.rangeLabel;
                        }

                        const newUrl = params.toString() ? `?${params.toString()}` : window.location.pathname;
                        window.history.replaceState({}, '', newUrl);
                    } catch (err) {
                        console.error('Profit report live load failed:', err);
                    } finally {
                        this.loading = false;
                    }
                }
            }
        }
    </script>
</x-app-layout>
