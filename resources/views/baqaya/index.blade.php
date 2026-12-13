<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Baqaya Management</h2>
                <p class="text-sm text-slate-500 mt-1">Track outstanding payments & send reminders</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg font-semibold text-sm flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-start gap-2">
                    <svg class="w-5 h-5 shrink-0 text-[#00A651]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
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

        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#E11D2E] shadow-sm">
                <div class="text-[10px] font-black text-red-700 uppercase tracking-widest mb-1">Total Baqaya</div>
                <div class="text-2xl font-black text-[#E11D2E] tabular-nums">Rs. {{ number_format($totalBaqaya, 0) }}</div>
                <div class="text-[10px] font-semibold text-gray-400 mt-1">Outstanding Amount</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#0A2540] shadow-sm">
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">Due Customers</div>
                <div class="text-2xl font-black text-[#0A2540] tabular-nums">{{ $totalCustomers }}</div>
                <div class="text-[10px] font-semibold text-gray-400 mt-1">With Outstanding Balance</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#00A651] shadow-sm">
                <div class="text-[10px] font-black text-[#00A651] uppercase tracking-widest mb-1">Cleared Accounts</div>
                <div class="text-2xl font-black text-[#00A651] tabular-nums">{{ $totalCleared ?? 0 }}</div>
                <div class="text-[10px] font-semibold text-gray-400 mt-1">Paid in Full (Moved to Cleared)</div>
            </div>
        </div>

        {{-- LIVE SEARCH (No Filter Button) --}}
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
                           id="live-search"
                           placeholder="Search customer by name or phone... (results update as you type)"
                           value="{{ request('search') }}"
                           class="w-full pl-12 pr-12 py-3.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">

                    {{-- Loading spinner --}}
                    <span id="search-spinner" class="absolute right-4 top-1/2 -translate-y-1/2 text-[#E11D2E] hidden">
                        <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </span>

                    {{-- Clear button --}}
                    <button type="button" id="clear-search"
                            onclick="clearSearch()"
                            class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-[#E11D2E] transition hidden">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                {{-- Result count --}}
                <div id="result-count" class="mt-2 text-xs text-gray-500 font-semibold hidden">
                    <span id="result-count-value"></span> result(s) found
                </div>
            </div>
        </div>

        {{-- Baqaya Table (results area) --}}
        <div id="results-area" class="transition-opacity duration-200">
            @include('baqaya.partials.table')
        </div>

    </div>

    @include('payments.partials.receive-modal')

    {{-- JavaScript --}}
    <script>
        // ═══════════════════════════════════════════════════════════════
        // LIVE SEARCH
        // ═══════════════════════════════════════════════════════════════
        let searchTimer = null;
        const searchInput = document.getElementById('live-search');
        const searchSpinner = document.getElementById('search-spinner');
        const clearBtn = document.getElementById('clear-search');
        const resultsArea = document.getElementById('results-area');
        const resultCount = document.getElementById('result-count');
        const resultCountValue = document.getElementById('result-count-value');

        // Show/hide clear button based on input value
        function updateClearButton() {
            if (searchInput.value.length > 0) {
                clearBtn.classList.remove('hidden');
            } else {
                clearBtn.classList.add('hidden');
            }
        }

        // On page load
        updateClearButton();
        if (searchInput.value.length > 0) {
            resultCount.classList.remove('hidden');
        }

        // Live search with debounce
        searchInput.addEventListener('input', function() {
            updateClearButton();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(performSearch, 300);
        });

        async function performSearch() {
            const query = searchInput.value.trim();
            searchSpinner.classList.remove('hidden');
            resultsArea.style.opacity = '0.5';

            const params = new URLSearchParams();
            if (query) params.set('search', query);

            try {
                const url = `{{ route('baqaya.index') }}?${params.toString()}&ajax=1`;
                const response = await fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) throw new Error('Network error');

                const html = await response.text();
                resultsArea.innerHTML = html;

                // Update URL
                const newUrl = params.toString() ? `?${params.toString()}` : window.location.pathname;
                window.history.replaceState({}, '', newUrl);

                // Show result count
                const rows = resultsArea.querySelectorAll('tbody tr[data-row]');
                if (query) {
                    resultCountValue.textContent = rows.length;
                    resultCount.classList.remove('hidden');
                } else {
                    resultCount.classList.add('hidden');
                }

            } catch (error) {
                console.error('Search failed:', error);
            } finally {
                searchSpinner.classList.add('hidden');
                resultsArea.style.opacity = '1';
            }
        }

        function clearSearch() {
            searchInput.value = '';
            updateClearButton();
            resultCount.classList.add('hidden');
            performSearch();
            searchInput.focus();
        }
    </script>
</x-app-layout>