<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Customers Ledger</h2>
                <p class="text-sm text-slate-500 mt-1">Due balances stay in Pending; cleared accounts move to Cleared table</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl" x-data="liveLedgerFilter()" x-init="init()">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-xl font-semibold text-sm flex items-center justify-between gap-3 flex-wrap shadow-sm">
                <div class="flex items-start gap-2.5">
                    <svg class="w-5 h-5 shrink-0 text-[#00A651]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
                @if(session('print_payment_id'))
                    <a href="{{ route('payments.print', ['payment' => session('print_payment_id'), 'back' => url()->current()]) }}"
                       class="px-3.5 py-1.5 rounded-lg bg-[#0A2540] hover:bg-[#123A62] text-white font-black text-xs transition">
                        Print Receipt →
                    </a>
                @endif
            </div>
        @endif

        {{-- LIVE SEARCH & FILTER BAR (No Search Button) --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
            <div class="p-4 sm:p-5 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <div class="relative flex-1">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#0A2540]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </span>
                    <input type="text"
                           x-model="search"
                           @input.debounce.300ms="fetchResults()"
                           placeholder="Search customer by name or phone... (live results)"
                           class="w-full pl-10 pr-10 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none text-sm font-semibold bg-slate-50 focus:bg-white text-[#0A2540] transition">

                    {{-- Loading spinner --}}
                    <span x-show="loading" style="display: none;" class="absolute right-3 top-1/2 -translate-y-1/2 text-[#E11D2E]">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </span>

                    {{-- Clear search --}}
                    <button type="button"
                            x-show="!loading && search.length > 0"
                            style="display: none;"
                            @click="clearSearch()"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#E11D2E] transition"
                            aria-label="Clear search">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <select x-model="filter"
                        @change="fetchResults()"
                        class="px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none text-sm font-bold bg-slate-50 focus:bg-white text-[#0A2540] cursor-pointer">
                    <option value="both" x-text="'Both Tables (Due & Cleared)'"></option>
                    <option value="due" x-text="'Due Only (' + dueTotal + ')'"></option>
                    <option value="paid" x-text="'Cleared Only (' + clearedTotal + ')'"></option>
                </select>
            </div>
        </div>

        {{-- LIVE RESULTS CONTAINER --}}
        <div id="ledger-results" :class="loading ? 'opacity-50' : 'opacity-100'" class="transition-opacity duration-200">
            @include('customers.partials.ledger_results')
        </div>

    </div>

    @include('payments.partials.receive-modal')
    @include('customers.partials.whatsapp-modal')

    <script>
        function liveLedgerFilter() {
            return {
                search: @json($search ?? ''),
                filter: @json($filter ?? 'both'),
                dueTotal: {{ $dueCustomers->total() }},
                clearedTotal: {{ $clearedCustomers->total() }},
                loading: false,
                controller: null,

                init() {},

                clearSearch() {
                    this.search = '';
                    this.fetchResults();
                },

                async fetchResults() {
                    if (this.controller) {
                        this.controller.abort();
                    }
                    this.controller = new AbortController();
                    this.loading = true;

                    const params = new URLSearchParams();
                    if (this.search.trim() !== '') {
                        params.set('search', this.search.trim());
                    }
                    if (this.filter && this.filter !== 'both') {
                        params.set('filter', this.filter);
                    }

                    const baseUrl = @json(route('customers.ledger.index'));
                    const ajaxParams = new URLSearchParams(params);
                    ajaxParams.set('ajax', '1');

                    try {
                        const res = await fetch(`${baseUrl}?${ajaxParams.toString()}`, {
                            signal: this.controller.signal,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'text/html'
                            }
                        });

                        if (!res.ok) throw new Error('Failed to load ledger results');

                        const html = await res.text();
                        const container = document.getElementById('ledger-results');
                        container.innerHTML = html;

                        const wrapper = container.firstElementChild;
                        if (wrapper) {
                            this.dueTotal = parseInt(wrapper.dataset.dueTotal || '0', 10);
                            this.clearedTotal = parseInt(wrapper.dataset.clearedTotal || '0', 10);
                        }

                        const cleanQs = params.toString();
                        const nextUrl = cleanQs ? `${window.location.pathname}?${cleanQs}` : window.location.pathname;
                        window.history.replaceState({}, '', nextUrl);
                    } catch (err) {
                        if (err.name !== 'AbortError') {
                            console.error('Customer ledger live search error:', err);
                        }
                    } finally {
                        this.loading = false;
                    }
                }
            };
        }
    </script>
</x-app-layout>
