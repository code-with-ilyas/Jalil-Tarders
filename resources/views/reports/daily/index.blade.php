<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Daily Operations (Roznamcha)</h2>
                <p id="daily-date-label" class="text-sm text-slate-500 mt-1 font-medium">
                    {{ $dateLabel }} · {{ $branchLabel }}
                </p>
            </div>
            <div class="flex gap-2 flex-wrap">
                <a id="export-pdf-btn"
                   href="{{ route('reports.daily.pdf', ['date' => $dateStr, 'branch_id' => $branchId]) }}"
                   class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-lg shadow-red-200 hover:-translate-y-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3"/>
                    </svg>
                    Export PDF
                </a>
                <a id="print-btn"
                   href="{{ route('reports.daily.print', ['date' => $dateStr, 'branch_id' => $branchId]) }}"
                   class="inline-flex items-center gap-2 bg-[#0A2540] hover:bg-[#123A62] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-md">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    Print Roznamcha
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl"
         x-data="liveDailyReport()"
         x-init="init()">

        {{-- FILTER BAR + SECTION TABS --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>

            <div class="p-4 space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            @click="setToday()"
                            :class="preset === 'today'
                                ? 'bg-[#E11D2E] text-white border-[#E11D2E] shadow-sm'
                                : 'bg-white text-[#0A2540] border-slate-200 hover:bg-red-50 hover:border-[#E11D2E]'"
                            class="px-3.5 py-1.5 rounded-full border font-bold text-xs transition-all">
                        Today
                    </button>
                    <button type="button"
                            @click="setYesterday()"
                            :class="preset === 'yesterday'
                                ? 'bg-[#E11D2E] text-white border-[#E11D2E] shadow-sm'
                                : 'bg-white text-[#0A2540] border-slate-200 hover:bg-red-50 hover:border-[#E11D2E]'"
                            class="px-3.5 py-1.5 rounded-full border font-bold text-xs transition-all">
                        Yesterday
                    </button>

                    {{-- Day Stepper + Date Picker --}}
                    <div class="flex items-center gap-1 px-2 py-1 rounded-xl border-2 border-slate-200 bg-slate-50">
                        <button type="button" @click="shiftDays(-1)" title="Previous Day"
                                class="px-2 py-0.5 rounded-lg text-xs font-black text-[#0A2540] hover:bg-slate-200 transition">
                            ◀
                        </button>
                        <input type="date" x-model="dateStr" @change="onDateChange()"
                               class="bg-transparent border-0 outline-none text-xs font-bold text-[#0A2540] px-1">
                        <button type="button" @click="shiftDays(1)" title="Next Day"
                                class="px-2 py-0.5 rounded-lg text-xs font-black text-[#0A2540] hover:bg-slate-200 transition">
                            ▶
                        </button>
                    </div>

                    @if($branches->isNotEmpty())
                        <div class="flex items-center gap-2">
                            <label for="daily-branch-select" class="text-[11px] font-black text-slate-500 uppercase tracking-wider">Branch:</label>
                            <select id="daily-branch-select" x-model="branchId" @change="fetchReport()"
                                    class="rounded-xl border-2 border-slate-200 bg-slate-50 text-xs font-bold text-[#0A2540] px-3 py-1.5 outline-none focus:border-[#0A2540]">
                                <option value="">All Branches</option>
                                @foreach($branches as $b)
                                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <span x-show="loading"
                          class="ml-auto flex items-center gap-1 text-[#E11D2E] text-xs font-black uppercase tracking-widest"
                          style="display: none;">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Loading
                    </span>
                </div>

                {{-- SECTION NAVIGATION TABS --}}
                <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100">
                    @php
                        $tabs = [
                            'all'        => 'All Overview',
                            'main'       => 'Main System (POS)',
                            'drivers'    => 'Drivers Side',
                            'payments'   => 'Payments & Expenses',
                            'stock'      => 'Purchases & Stock',
                            'activities' => 'Activity Timeline',
                        ];
                    @endphp
                    @foreach($tabs as $tabKey => $tabLabel)
                        <button type="button"
                                @click="activeTab = '{{ $tabKey }}'"
                                :class="activeTab === '{{ $tabKey }}'
                                    ? 'bg-[#0A2540] text-white border-[#0A2540] shadow-sm'
                                    : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                                class="px-3 py-1.5 rounded-lg border text-xs font-bold transition-all">
                            {{ $tabLabel }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- LIVE RESULTS CONTAINER --}}
        <div id="daily-report-results"
             :class="loading ? 'opacity-50 pointer-events-none' : 'opacity-100'"
             class="transition-opacity duration-200 space-y-5">
            @include('reports.daily.partials.content')
        </div>
    </div>

    <script>
        function liveDailyReport() {
            return {
                dateStr: '{{ $dateStr }}',
                preset: '{{ $preset }}',
                branchId: '{{ $branchId ?? '' }}',
                activeTab: 'all',
                loading: false,
                todayStr: '{{ now()->format('Y-m-d') }}',
                yesterdayStr: '{{ now()->subDay()->format('Y-m-d') }}',

                init() {
                    this.syncActionLinks();
                },

                setToday() {
                    this.dateStr = this.todayStr;
                    this.preset = 'today';
                    this.fetchReport();
                },

                setYesterday() {
                    this.dateStr = this.yesterdayStr;
                    this.preset = 'yesterday';
                    this.fetchReport();
                },

                shiftDays(delta) {
                    const base = new Date(this.dateStr + 'T12:00:00');
                    base.setDate(base.getDate() + delta);
                    const y = base.getFullYear();
                    const m = String(base.getMonth() + 1).padStart(2, '0');
                    const d = String(base.getDate()).padStart(2, '0');
                    this.dateStr = `${y}-${m}-${d}`;
                    this.onDateChange();
                },

                onDateChange() {
                    if (this.dateStr === this.todayStr) {
                        this.preset = 'today';
                    } else if (this.dateStr === this.yesterdayStr) {
                        this.preset = 'yesterday';
                    } else {
                        this.preset = 'custom';
                    }
                    this.fetchReport();
                },

                syncActionLinks() {
                    const params = new URLSearchParams({ date: this.dateStr });
                    if (this.branchId) params.set('branch_id', this.branchId);

                    const pdfBtn = document.getElementById('export-pdf-btn');
                    const printBtn = document.getElementById('print-btn');
                    if (pdfBtn) pdfBtn.href = `{{ route('reports.daily.pdf') }}?${params.toString()}`;
                    if (printBtn) printBtn.href = `{{ route('reports.daily.print') }}?${params.toString()}`;
                },

                async fetchReport() {
                    this.loading = true;
                    this.syncActionLinks();

                    const params = new URLSearchParams({
                        date: this.dateStr,
                        ajax: '1',
                    });
                    if (this.branchId) params.set('branch_id', this.branchId);

                    try {
                        const res = await fetch(`{{ route('reports.daily.index') }}?${params.toString()}`, {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                            cache: 'no-store',
                        });
                        if (!res.ok) throw new Error('Failed to load report');

                        const html = await res.text();
                        const container = document.getElementById('daily-report-results');
                        container.innerHTML = html;

                        const meta = container.querySelector('#daily-report-meta');
                        const headerLabel = document.getElementById('daily-date-label');
                        if (meta && headerLabel) {
                            headerLabel.textContent = meta.dataset.label || '';
                        }

                        const urlParams = new URLSearchParams({ date: this.dateStr });
                        if (this.branchId) urlParams.set('branch_id', this.branchId);
                        window.history.replaceState({}, '', `{{ route('reports.daily.index') }}?${urlParams.toString()}`);
                    } catch (e) {
                        console.error(e);
                    } finally {
                        this.loading = false;
                    }
                }
            };
        }
    </script>
</x-app-layout>
