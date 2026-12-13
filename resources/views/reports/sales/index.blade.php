<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Sales Reports</h2>
                <p id="sales-range-label" class="text-sm text-slate-500 mt-1 font-medium">{{ $rangeLabel }}</p>
            </div>
            <div class="flex gap-2 flex-wrap">
                <a id="export-pdf-btn" href="{{ route('reports.sales.pdf', request()->query()) }}"
                   class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-lg shadow-red-200 hover:-translate-y-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3"/></svg>
                    Export PDF
                </a>
                <button type="button" onclick="printReport()"
                        class="inline-flex items-center gap-2 bg-[#0A2540] hover:bg-[#123A62] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-md">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Print
                </button>
            </div>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl" x-data="liveSalesReport()" x-init="init()">

        {{-- LIVE FILTER BAR --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>

            <div class="p-4">
                <div class="flex flex-wrap items-center gap-2">
                    @php
                        $presets = [
                            'today'      => 'Today',
                            'yesterday'  => 'Yesterday',
                            'this_week'  => 'This Week',
                            'this_month' => 'This Month',
                            'last_month' => 'Last Month',
                            'last_7'     => 'Last 7 Days',
                        ];
                    @endphp
                    @foreach($presets as $key => $label)
                        <button type="button"
                                @click="range = '{{ $key }}'; doSearch()"
                                :class="range === '{{ $key }}'
                                    ? 'bg-[#E11D2E] text-white border-[#E11D2E] shadow-sm'
                                    : 'bg-white text-[#0A2540] border-slate-200 hover:bg-red-50 hover:border-[#E11D2E]'"
                                class="px-3.5 py-1.5 rounded-full border font-bold text-xs transition-all">
                            {{ $label }}
                        </button>
                    @endforeach

                    {{-- Custom Date Range --}}
                    <div class="flex items-center gap-1.5 ml-auto px-3 py-1 rounded-xl border-2 border-slate-200 bg-slate-50">
                        <input type="date" x-model="fromDate" @change="range = 'custom'; doSearch()"
                               class="bg-transparent border-0 outline-none text-xs font-bold text-[#0A2540] px-1 w-32">
                        <span class="text-[#E11D2E] text-xs font-black">→</span>
                        <input type="date" x-model="toDate" @change="range = 'custom'; doSearch()"
                               class="bg-transparent border-0 outline-none text-xs font-bold text-[#0A2540] px-1 w-32">
                    </div>
                    <button type="button" @click="range = 'custom'; doSearch()"
                            :class="range === 'custom'
                                ? 'bg-[#0A2540] text-white border-[#0A2540]'
                                : 'bg-slate-100 text-[#0A2540] border-slate-200 hover:bg-[#0A2540] hover:text-white'"
                            class="px-3.5 py-1.5 rounded-full border font-bold text-xs transition-all">
                        Custom
                    </button>

                    {{-- Loading Spinner --}}
                    <span x-show="loading" class="flex items-center gap-1 text-[#E11D2E] text-xs font-black uppercase tracking-widest" style="display: none;">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Loading
                    </span>
                </div>
            </div>
        </div>

        {{-- RESULTS AREA (Includes live #print-report-area so print stays synced!) --}}
        <div id="sales-report-results" :class="loading ? 'opacity-50' : 'opacity-100'" class="transition-opacity duration-200 space-y-5">
            @include('reports.sales.partials.content')
        </div>

    </div>

    {{-- PRINT STYLES — Only print #print-report-area --}}
    <style>
        @media print {
            body * { visibility: hidden !important; }
            #print-report-area, #print-report-area * { visibility: visible !important; }
            #print-report-area {
                display: block !important;
                position: absolute !important;
                left: 0 !important; top: 0 !important; width: 100% !important;
                background: #fff !important; margin: 0 !important; padding: 0 !important;
            }
            #print-report-area * { color: #000 !important; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            #print-report-area .section-head,
            #print-report-area .section-head *,
            #print-report-area table.data tfoot,
            #print-report-area table.data tfoot * { color: #fff !important; }
            #print-report-area .section-head,
            #print-report-area table.data tfoot { background: #000 !important; }
            #print-report-area table.data thead tr { background: #e8e8e8 !important; }
            #print-report-area table.data tbody tr:nth-child(even) td { background: #f5f5f5 !important; }
            #print-report-area .kpi { background: #f0f0f0 !important; border: 1px solid #000 !important; }
            #print-report-area tr { break-inside: avoid !important; }
            #print-report-area thead { display: table-header-group !important; }
        }
    </style>

    <script>
        function liveSalesReport() {
            return {
                range: '{{ $range }}',
                fromDate: '{{ $from->format('Y-m-d') }}',
                toDate: '{{ $to->format('Y-m-d') }}',
                loading: false,
                timer: null,

                init() {},

                doSearch() {
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => this.performSearch(), 200);
                },

                async performSearch() {
                    this.loading = true;

                    const params = new URLSearchParams();
                    params.set('range', this.range);
                    if (this.range === 'custom') {
                        if (this.fromDate) params.set('from', this.fromDate);
                        if (this.toDate) params.set('to', this.toDate);
                    }

                    try {
                        const url = `{{ route('reports.sales.index') }}?${params.toString()}&ajax=1`;
                        const response = await fetch(url, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });

                        if (!response.ok) throw new Error('Network error');

                        const html = await response.text();
                        const container = document.getElementById('sales-report-results');
                        container.innerHTML = html;

                        // Sync header range label + PDF download link with selected filter
                        const metaNode = container.querySelector('#print-report-area');
                        if (metaNode && metaNode.dataset.rangeLabel) {
                            const lbl = document.getElementById('sales-range-label');
                            if (lbl) lbl.textContent = metaNode.dataset.rangeLabel;
                        }
                        const pdfBtn = document.getElementById('export-pdf-btn');
                        if (pdfBtn) {
                            pdfBtn.href = `{{ route('reports.sales.pdf') }}?${params.toString()}`;
                        }

                        const newUrl = params.toString() ? `?${params.toString()}` : window.location.pathname;
                        window.history.replaceState({}, '', newUrl);

                    } catch (error) {
                        console.error('Search failed:', error);
                    } finally {
                        this.loading = false;
                    }
                }
            }
        }

        function printReport() {
            const printArea = document.getElementById('print-report-area');
            if (!printArea) {
                alert('Print content not found.');
                return;
            }
            printArea.style.display = 'block';
            setTimeout(function() {
                window.print();
                setTimeout(function() {
                    printArea.style.display = 'none';
                }, 500);
            }, 200);
        }
    </script>
</x-app-layout>
